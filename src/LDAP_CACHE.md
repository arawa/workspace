# Cache du backend LDAP de Nextcloud (`user_ldap`)

Contexte : un parcours des utilisateurs provoque un timeout chez un client dont les
utilisateurs viennent de LDAP. Le timeout survient au premier passage, pas aux suivants.
Ce document recense dans le code ce qui explique ce comportement, puis indique comment
préremplir le cache avec `occ`.

Les chemins sont relatifs à la racine du dépôt `nextcloud/server`.

---

## 1. Ce que le code met en cache

L'app `user_ldap` utilise deux niveaux de cache : un cache partagé (Redis ou APCu) avec
une durée de vie, et des caches en mémoire PHP. Le premier passage fait en plus un
travail persistant en base de données.

### 1.1 Cache partagé (Redis / APCu) avec une durée de vie (TTL)

**Création du cache**, dans `apps/user_ldap/lib/Connection.php:158-161` :

```php
$memcache = Server::get(ICacheFactory::class);
if ($memcache->isAvailable()) {
    $this->cache = $memcache->createDistributed();
}
```

- `createDistributed()` (`lib/private/Memcache/Factory.php:189`) instancie la classe
  configurée dans `memcache.distributed` (`config.php`), donc Redis si
  `\OC\Memcache\Redis` y est déclaré.
- `isAvailable()` (`lib/private/Memcache/Factory.php:234`) ne renvoie `false` que si
  aucun cache n'est configuré (`NullCache`).

**Lecture et écriture** : `getFromCache()` et `writeToCache()` dans
`apps/user_ldap/lib/Connection.php:285-318`.

- Les clés ont la forme `LDAP-<configID>-<configPrefix>-` suivie du sha256 de la clé
  logique (`getCacheKey()`, `Connection.php:273`).
- La durée de vie vient de `ldapCacheTTL`, soit `ldap_cache_ttl`, **600 s par défaut**
  (`apps/user_ldap/lib/Configuration.php:530`).
- Si le TTL vaut 0, rien n'est lu ni écrit (`Connection.php:289` et `310`).

**Le même mécanisme dans le proxy multi-serveurs** : `apps/user_ldap/lib/Proxy.php:34-36`.
Il mémorise sur quelle configuration LDAP se trouve chaque utilisateur
(`apps/user_ldap/lib/User_Proxy.php:76-126`).

**Clés utilisées pendant un parcours des utilisateurs**, dans `apps/user_ldap/lib/User_LDAP.php` :

| Clé | Lignes | Contenu |
|---|---|---|
| `getUsers-<search>-<limit>-<offset>` | 229-263 | Liste complète renvoyée par `getUsers()` |
| `userExistsOnLDAP<uid>` | 283-319 | Existence de l'utilisateur côté LDAP |
| `userExists<uid>` | 331-346 | Existence de l'utilisateur |
| `getHome<uid>` | 414 | Dossier personnel |
| `getDisplayName<uid>` | 488-499 | Nom affiché |
| `getDisplayNames-<search>-<limit>-<offset>` | 531-541 | Liste uid → nom affiché |
| `countUsers-<filter>-<limit>` | 583-588 | Nombre d'utilisateurs |
| `getUserNameFromLoginName-<login>` | 76-101 | Résolution login → uid |

S'y ajoutent les fonctions de `apps/user_ldap/lib/Access.php:738-770`
(`cacheUserHome()`, `cacheUserExists()`, `cacheUserDisplayName()`). `cacheUserExists()`
est appelée pour chaque utilisateur depuis `fetchListOfUsers()` (`Access.php:908`).

Côté groupes, `apps/user_ldap/lib/Group_LDAP.php` (lignes 74 à 976) met en cache les
appartenances, les membres et les groupes d'un utilisateur, ainsi que
`fetchListOfGroups_…` (`Access.php:952`).

Conséquence : pendant 10 minutes après un premier parcours, un second `getUsers()` avec
les mêmes paramètres ne fait **aucune requête LDAP**.

### 1.2 Caches en mémoire PHP (le temps d'une requête ou d'une commande)

Ce sont des `CappedMemoryCache`, vidés à la fin du processus. Ils ne servent donc pas
d'une exécution à l'autre :

- `apps/user_ldap/lib/User/Manager.php:49-50` : `usersByDN`, `usersByUid`
- `apps/user_ldap/lib/Group_LDAP.php:53-55` : `cachedGroupMembers`,
  `cachedGroupsByMember`, `cachedNestedGroups`
- `apps/user_ldap/lib/Access.php:67` : `intermediates`
- `apps/user_ldap/lib/Helper.php:24` : `sanitizeDnCache`

Il existe aussi un cache local (APCu) pour la table de correspondance entre utilisateurs
Nextcloud et DN LDAP : `apps/user_ldap/lib/Mapping/AbstractMapping.php:81`
(`createLocal('ldap/map/…')`).
- Il est **désactivé en ligne de commande** (`$this->isCLI`, ligne 71).
- Il est piloté par la valeur d'app `user_ldap.use_local_mapping_cache`
  (`auto` / `yes` / autre).

### 1.3 Pourquoi le premier passage est plus lent : ce n'est pas que du cache

Dans `Access::fetchListOfUsers()` (`apps/user_ldap/lib/Access.php:890-915`) :

1. Chaque utilisateur pas encore connu de Nextcloud passe par `dn2ocname()`
   (`Access.php:489`). Cette fonction lit l'UUID dans LDAP, vérifie que le nom est
   unique et écrit dans la table **`oc_ldap_user_mapping`**.
2. `batchApplyUserAttributes()` (`Access.php:923`) appelle ensuite `processAttributes()`
   (`apps/user_ldap/lib/User/User.php:97`). Celle-ci met à jour l'email, le quota, le
   profil, l'**avatar**, etc.
3. Cette mise à jour concerne les utilisateurs nouvellement associés, ou **tous** les
   utilisateurs si `backgroundjobs_mode` vaut `ajax` (`Access.php:895` et `908`).

Le premier passage cumule donc les recherches LDAP, les écritures en base de cette
correspondance et la mise à jour des attributs, avatars compris. Les passages suivants
lisent la correspondance déjà en base et le cache Redis.

### 1.4 Pistes pour confirmer chez le client

- Vérifier `memcache.distributed` dans `config.php`, puis regarder les clés Redis :
  `redis-cli --scan --pattern '*LDAP-user_ldap*'`.
- Mettre temporairement la durée de vie à 0 :
  `occ ldap:set-config <s01> ldapCacheTTL 0`. Si chaque passage devient aussi lent que
  le premier, c'est le cache Redis qui joue.
- Compter les lignes de `oc_ldap_user_mapping` avant et après le premier passage. Si ce
  nombre augmente, l'association initiale des comptes fait partie du coût.
- Vérifier `backgroundjobs_mode` : en mode `ajax`, les attributs sont réappliqués à
  chaque passage.

---

## 2. Préremplir le cache avec `occ`

Il n'existe pas de commande de « préchauffage » dédiée. Deux commandes passent
cependant par le code qui remplit le cache :

```bash
# Parcourt tous les utilisateurs LDAP via le backend LDAP
sudo -u www-data php occ ldap:search "" --limit 0 > /dev/null

# Équivalent, mais tous backends confondus
sudo -u www-data php occ user:list --limit 0 > /dev/null
```

### 2.1 Chemin dans le code

- `occ ldap:search` (`apps/user_ldap/lib/Command/Search.php`) appelle
  `User_Proxy::getDisplayNames()` (`apps/user_ldap/lib/User_Proxy.php:310`).
- `occ user:list` (`core/Command/User/ListCommand.php:73`) appelle
  `Manager::searchDisplayName()` (`lib/private/User/Manager.php:303`), qui appelle
  `getDisplayNames()` sur chaque backend.
- Dans les deux cas, on arrive à `User_LDAP::getDisplayNames()`
  (`apps/user_ldap/lib/User_LDAP.php:530`). Celle-ci appelle `getUsers()`, qui appelle
  `fetchListOfUsers()` et `nextcloudUserNames()`, puis `getDisplayName()` pour chaque
  utilisateur.

Le `--limit 0` est indispensable : sans lui, les valeurs par défaut sont **15**
utilisateurs pour `ldap:search` et **500** pour `user:list`. Le processus CLI n'a pas
de `max_execution_time`, donc il ne subit pas le timeout.

### 2.2 Ce que ces commandes remplissent

| Élément | Où | Durée de vie | Réutilisable par l'application ? |
|---|---|---|---|
| Correspondance DN ↔ uid (`dn2ocname`) et attributs initiaux (email, quota, avatar…) | Base de données, `oc_ldap_user_mapping` | **Permanente** | Oui, c'est le gain principal |
| `userExists<uid>`, `userExistsOnLDAP<uid>`, `getDisplayName<uid>` | Redis | `ldap_cache_ttl` (600 s) | Oui, ces clés sont par utilisateur |
| `getUsers-<search>-<limit>-<offset>`, `getDisplayNames-…` | Redis | 600 s | Seulement si l'application utilise **les mêmes** search/limit/offset |

### 2.3 Points d'attention

1. **Durée de vie de 10 minutes.** Pour que le cache Redis serve, la commande doit
   tourner juste avant l'opération. Sinon, il faut augmenter la durée :
   ```bash
   sudo -u www-data php occ ldap:set-config s01 ldapCacheTTL 3600
   ```
   La correspondance en base, elle, reste acquise définitivement. C'est probablement
   elle qui explique l'essentiel de l'écart entre le premier passage et les suivants.
2. **Il faut que le CLI utilise vraiment Redis.** Si `memcache.distributed` vaut APCu,
   le cache du CLI n'est pas partagé avec PHP-FPM : seul le gain en base subsiste. Avec
   Redis, CLI et web partagent les clés, puisque le préfixe vient du même `config.php`.
3. **Le mode des tâches de fond.** Si `backgroundjobs_mode` vaut `ajax`, les attributs
   sont réappliqués à chaque passage (`Access.php:895`). Passer en `cron` allège aussi
   les passages suivants.

### 2.4 Recommandation

Lancer `occ ldap:search "" --limit 0` une fois après chaque arrivée de nouveaux comptes
LDAP. Cela devrait suffire à supprimer le timeout du premier passage, l'essentiel du gain
venant de la correspondance enregistrée en base. Pour le valider, comparer chez le client
le temps de l'opération avant et après ce lancement.