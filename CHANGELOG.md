# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 4.5.2 - 2026-12-22

This release mostly fixes bugs: adding users to a workspace, importing users from a CSV file, and the user counters. It also makes the list of workspaces faster on instances with many users.

### Fixed

- Fix Workspace Managers seeing workspaces they do not manage by @zak39 in [#1841](https://github.com/arawa/workspace/pull/1841)
- Fix a failed quota change showing the workspace as unlimited by @zak39 in [#1850](https://github.com/arawa/workspace/pull/1850)
- Fix the user search failing on special characters and unknown accounts by @zak39 in [#1853](https://github.com/arawa/workspace/pull/1853)
- Stop the user picture from opening a menu when searching for users to add by @zak39 in [#1867](https://github.com/arawa/workspace/pull/1867)
- Fix the link to a user's profile by @zak39 in [#1876](https://github.com/arawa/workspace/pull/1876)
- Fix two users with the same name being changed or removed together when adding users to a workspace by @zak39 in [#1914](https://github.com/arawa/workspace/pull/1914)
- Fix the empty user counter of a new workspace, the missing Workspace Managers after a search, and the error page shown to users who cannot open Workspace by @zak39 in [#1928](https://github.com/arawa/workspace/pull/1928)
- Fix the number of users of each workspace in the left menu by @zak39 in [#1780](https://github.com/arawa/workspace/pull/1780)
- Fix the workspace list timing out when there are many workspaces by @zak39 in [#1706](https://github.com/arawa/workspace/pull/1706)
- Fix the app failing to enable on MySQL with a "key too long" error by @zak39 in [#1720](https://github.com/arawa/workspace/pull/1720)
- Fix the search bar being too narrow in the "Add a group" window by @zak39 in [#1958](https://github.com/arawa/workspace/pull/1958)
- Fix the database checking script, which stopped before running any check by @zak39 in [#1881](https://github.com/arawa/workspace/pull/1881)

### Fixed: importing users from a CSV file

- Importing no longer fails on empty lines by @zak39 in [#1911](https://github.com/arawa/workspace/pull/1911)
- Importing no longer fails when a line has an extra column by @zak39 in [#1918](https://github.com/arawa/workspace/pull/1918)
- Importing works when the column names have capitals by @zak39 in [#1920](https://github.com/arawa/workspace/pull/1920)
- Importing no longer lists the same person twice, and ignores spaces around names by @zak39 in [#1901](https://github.com/arawa/workspace/pull/1901)
- Importing works for LDAP users who have never logged in, and shows progress while it runs by @zak39 in [#1857](https://github.com/arawa/workspace/pull/1857)

### Changed

- Show the user's picture when searching for users to add by @zak39 in [#1854](https://github.com/arawa/workspace/pull/1854)
- Use the same style for user names in the workspace user list and the user search by @zak39 in [#1855](https://github.com/arawa/workspace/pull/1855)
- Type a group name right away when creating or renaming a workspace group by @zak39 in [#1870](https://github.com/arawa/workspace/pull/1870)
- Improve the wording of the group removal confirmation messages by @zak39 in [#1859](https://github.com/arawa/workspace/pull/1859)
- The error shown when a group cannot be attached now reads "Error adding group" by @zak39 in [#1922](https://github.com/arawa/workspace/pull/1922)
- Update the colors of the add users panel to the Nextcloud theme by @zak39 in [#1940](https://github.com/arawa/workspace/pull/1940)
- Make spacing in the Workspace interface consistent with Nextcloud by @zak39 in [#1942](https://github.com/arawa/workspace/pull/1942)
- Make the workspace API documentation match what the API returns by @zak39 in [#1893](https://github.com/arawa/workspace/pull/1893)

### Performance

- Faster group search when adding a group to a workspace by @zak39 in [#1872](https://github.com/arawa/workspace/pull/1872)
- Speed up the workspace list on instances with many users by @zak39 in [#1891](https://github.com/arawa/workspace/pull/1891)
- Faster display of the workspace managers in the list of workspaces by @zak39 in [#1903](https://github.com/arawa/workspace/pull/1903)

### Behind the scenes

These changes do not alter what you see in Workspace. They concern the people who build and test the app.

- Fix building the app from a clean checkout by @zak39 in [#1856](https://github.com/arawa/workspace/pull/1856)
- Fix the unit tests that fail in CI because the app is not enabled by @zak39 in [#1847](https://github.com/arawa/workspace/pull/1847)
- Run the PHP code style check in its own faster CI job by @zak39 in [#1873](https://github.com/arawa/workspace/pull/1873)
- Fix and complete the old entries of the changelog by @zak39 in [#1875](https://github.com/arawa/workspace/pull/1875)
- Simplify the code that adds workspace managers by @zak39 in [#1880](https://github.com/arawa/workspace/pull/1880)
- Clean up unused code in the web interface by @zak39 in [#1889](https://github.com/arawa/workspace/pull/1889)
- Add the automated browser tests by @zak39 in [#1930](https://github.com/arawa/workspace/pull/1930)

## 4.5.1 - 2026-11-30

### Security

This release fixes 14 security vulnerabilities. We strongly recommend updating as soon as possible.

**High severity**

- Two OCS API endpoints that manage workspace groups now check that the user is allowed to use them ([GHSA-38v9-xj3r-9pv9](https://github.com/arawa/workspace/security/advisories/GHSA-38v9-xj3r-9pv9))
- Workspace Managers can no longer act on groups outside their own workspace ([GHSA-vhcm-9m7g-4vxm](https://github.com/arawa/workspace/security/advisories/GHSA-vhcm-9m7g-4vxm))
- Workspace Managers can no longer change user roles in other workspaces ([GHSA-5ffw-m684-fgf7](https://github.com/arawa/workspace/security/advisories/GHSA-5ffw-m684-fgf7))

**Medium severity**

- Workspace Managers can no longer change the members of, or delete, a Nextcloud group attached to their workspace when its name starts with "G-" ([GHSA-grfg-h99m-ccvx](https://github.com/arawa/workspace/security/advisories/GHSA-grfg-h99m-ccvx))
- Workspace Managers can no longer read the members, e-mail addresses and groups of other workspaces ([GHSA-hh7j-gf2p-8vqj](https://github.com/arawa/workspace/security/advisories/GHSA-hh7j-gf2p-8vqj)), see also [#1723](https://github.com/arawa/workspace/pull/1723)
- Only the users allowed to create workspaces can create them ([GHSA-2g2p-ccw8-9c36](https://github.com/arawa/workspace/security/advisories/GHSA-2g2p-ccw8-9c36))
- Error notifications no longer interpret their text as HTML ([GHSA-w852-qf39-qm5g](https://github.com/arawa/workspace/security/advisories/GHSA-w852-qf39-qm5g))

**Low severity**

- Workspace Managers can no longer tell which Nextcloud groups exist ([GHSA-4vmr-x4c6-32mg](https://github.com/arawa/workspace/security/advisories/GHSA-4vmr-x4c6-32mg))
- Wildcard characters in workspace names no longer leak which names exist or block valid names ([GHSA-2h36-5wq7-3mp6](https://github.com/arawa/workspace/security/advisories/GHSA-2h36-5wq7-3mp6))
- A new workspace no longer adopts existing groups that carry its group ids, members included ([GHSA-4jv9-rxhh-mccf](https://github.com/arawa/workspace/security/advisories/GHSA-4jv9-rxhh-mccf))
- Vulnerable third-party JavaScript packages are updated ([GHSA-83x6-wx52-hhm9](https://github.com/arawa/workspace/security/advisories/GHSA-83x6-wx52-hhm9))
- Error responses no longer disclose server paths and stack traces ([GHSA-pjgm-969f-h4q5](https://github.com/arawa/workspace/security/advisories/GHSA-pjgm-969f-h4q5))
- Workspace colors are now validated before they are stored ([GHSA-vpw2-fpg5-62h4](https://github.com/arawa/workspace/security/advisories/GHSA-vpw2-fpg5-62h4))
- The OCS API no longer tells whether a workspace exists, and a removed manager no longer keeps manager access ([GHSA-w6f9-9h56-rcq3](https://github.com/arawa/workspace/security/advisories/GHSA-w6f9-9h56-rcq3))

### Fixed

- Fix removing the Workspace Manager role from users imported via CSV by @zak39 in [#1710](https://github.com/arawa/workspace/pull/1710)
- Fix errors when a workspace's team folder has been deleted by @zak39 in [#1722](https://github.com/arawa/workspace/pull/1722)
- Fix error notifications showing an unreadable technical message by @zak39 in [#1716](https://github.com/arawa/workspace/pull/1716)
- Stop PHP warnings in the logs when a user without access opens Workspace by @zak39 in [#1728](https://github.com/arawa/workspace/pull/1728)
- Show a clear error when Workspace is enabled before Team folders by @zak39 in [#1725](https://github.com/arawa/workspace/pull/1725)
- Show a clear message when the Team folders app is disabled by @zak39 in [#1762](https://github.com/arawa/workspace/pull/1762)
- Fix renaming a workspace by @zak39 in [#1776](https://github.com/arawa/workspace/pull/1776)
- Fix the quota option of the workspace creation command, and report API errors properly by @zak39 in [#1777](https://github.com/arawa/workspace/pull/1777)

### Changed

- Replace the plain text link on the access-denied page with a proper button by @zak39 in [#1714](https://github.com/arawa/workspace/pull/1714)
- Keep translations up to date on the 4.5 release line by @zak39 in [#1757](https://github.com/arawa/workspace/pull/1757)

### Misc

- Fix broken automated tests on the 4.5 branch by @zak39 in [#1708](https://github.com/arawa/workspace/pull/1708)

## 4.5.0 - 2026-09-16

### Changed

- Remove space before questionmark by @rakekniven in https://github.com/arawa/workspace/pull/1693
- Changes to follow guidelines by @rakekniven in https://github.com/arawa/workspace/pull/1694


### Added

- Add workspace creation permission for workspace managers by @zak39 in [#1674](https://github.com/arawa/workspace/pull/1674), [#1681](https://github.com/arawa/workspace/pull/1681), [#1690](https://github.com/arawa/workspace/pull/1690), [#1683](https://github.com/arawa/workspace/pull/1683), [#1696](https://github.com/arawa/workspace/pull/1696), [#1699](https://github.com/arawa/workspace/pull/1699)
- Support Nextcloud 35 by @zak39 in [#1687](https://github.com/arawa/workspace/pull/1687)
- Add logging for workspace creation with user ID by @zak39 in [#1679](https://github.com/arawa/workspace/pull/1679)

## 4.4.1 - 2026-05-02

### Changed

- v4.4.1 [#1665](https://github.com/arawa/workspace/pull/1665) 

### Fixed

- Use correct string delimiters in query conditions for PostgreSQL by @ThibautPlg , @zak39 in [#1660](https://github.com/arawa/workspace/pull/1660)
- Ensure groupfolder existence check returns null and format folder info correctly by @ThibautPlg , @zak39 in [#1662](https://github.com/arawa/workspace/pull/1662)

### Docs

- Update CHANGELOG for v4.4.0 by @zak39 in [#1654](https://github.com/arawa/workspace/pull/1654)


## 4.4.0 - 2026-04-16

### Added

- Backport: Disable added groups via occ command by @zak39 in [#1647](https://github.com/arawa/workspace/pull/1647)

### Changed

- v4.4.0 by @zak39 in [#1652](https://github.com/arawa/workspace/pull/1652)

### Fixed

- Backport: Remove user from WorkspaceManagers group when not a workspace manager by @zak39 in [#1650](https://github.com/arawa/workspace/pull/1650)

## 4.3.1 - 2026-03-23

### Added

- Backport: Add workspace support for Nextcloud 33 by @zak39 in [#1629](https://github.com/arawa/workspace/pull/1629)

### Changed

- Backport: Make compatibility with Nextcloud 33 by @zak39 in [#1628](https://github.com/arawa/workspace/pull/1628)

### Fixed

- Backport: Translate duplicate workspace name error message by @zak39 in [#1638](https://github.com/arawa/workspace/pull/1638)

### Docs

- Rename title for workspace pagination feature by @zak39 in [#1588](https://github.com/arawa/workspace/pull/1588)

### Misc

- Backport: Add Transifex support for stable4.2 and stable4.3 by @zak39 in [#1619](https://github.com/arawa/workspace/pull/1619)
- Backport: Add all PRs for v4.2.0 to CHANGELOG by @zak39 in [#1622](https://github.com/arawa/workspace/pull/1622)
- v4.3.1-rc1 by @zak39 in [#1630](https://github.com/arawa/workspace/pull/1630)
- v4.3.1 by @zak39 in [#1640](https://github.com/arawa/workspace/pull/1640)

## [4.3.0] - 2026-01-13

### Added

- Add support for German language by @zak39 in [#1490](https://github.com/arawa/workspace/pull/1490)
- Add translator comment for 'WM' abbreviation by @rakekniven in [#1505](https://github.com/arawa/workspace/pull/1505)
- Implement pagination for workspace listing by @zak39 in [#1545](https://github.com/arawa/workspace/pull/1545), [#1540](https://github.com/arawa/workspace/pull/1540), [#1537](https://github.com/arawa/workspace/pull/1537), [#1543](https://github.com/arawa/workspace/pull/1543), [#1544](https://github.com/arawa/workspace/pull/1544)

### Changed

- v4.3.0 by @zak39 in [#1585](https://github.com/arawa/workspace/pull/1585)
- Increase the width of the role column by @zak39 in [#1471](https://github.com/arawa/workspace/pull/1471)
- Use Nextcloud 32 as the minimal and maximum version by @zak39 in [#1465](https://github.com/arawa/workspace/pull/1465)
- Fix wording in OCS API, CLI, log and web interface by @ThibautPlg in [#1498](https://github.com/arawa/workspace/pull/1498)
- Resolve translation issues by @zak39 in [#1501](https://github.com/arawa/workspace/pull/1501)
- Show WM description on checkbox hover by @zak39 in [#1508](https://github.com/arawa/workspace/pull/1508)
- English wording(s) improvements by @Jerome-Herbinet in [#1517](https://github.com/arawa/workspace/pull/1517)
- Use a lighter color for "New workspace" button by @zak39 in [#1527](https://github.com/arawa/workspace/pull/1527)
- Set added group icon to 16px in action menu by @zak39 in [#1529](https://github.com/arawa/workspace/pull/1529)
- Add new RequireExistingUsers attribute by @zak39 in [#1552](https://github.com/arawa/workspace/pull/1552)
- Add error message translations for Transifex by @zak39 in [#1569](https://github.com/arawa/workspace/pull/1569)
- Replace "Delete user" with "Remove user" (more appropriate meaning) by @Jerome-Herbinet in [#1576](https://github.com/arawa/workspace/pull/1576)
- Improve translations by @zak39 in [#1584](https://github.com/arawa/workspace/pull/1584)


### Fixed

- Show email addresses in the options results after searching for users by @zak39 in [#1464](https://github.com/arawa/workspace/pull/1464)
- Improve the time to display more than 1500 workspaces by @zak39 in [#1484](https://github.com/arawa/workspace/pull/1484)
- Replace spaceId with spacename in added group removal message by @zak39 in [#1578](https://github.com/arawa/workspace/pull/1578)
- Remove users from Workspace Manager after refreshing workspace view by @zak39 in [#1577](https://github.com/arawa/workspace/pull/1577)
- Remove users from Workspace Manager after refreshing group view by @zak39 in [#1580](https://github.com/arawa/workspace/pull/1580)
- Use space ID instead of workspace manager GID when adding a user to the group by @zak39 in [#1477](https://github.com/arawa/workspace/pull/1477)
- Show an error message for duplicate workspace creation with the occ command by @zak39 in [#1497](https://github.com/arawa/workspace/pull/1497)
- Display the disk usage for a workspace by @zak39 in [#1496](https://github.com/arawa/workspace/pull/1496)
- Remove a workspace compatible with Nextcloud 32 and Groupfolders 20 or more by @zak39 in [#1494](https://github.com/arawa/workspace/pull/1494)
- Move the workspace managers column content to the left by @zak39 in [#1499](https://github.com/arawa/workspace/pull/1499)
- Fix typo in CSV structure message by @rakekniven in [#1518](https://github.com/arawa/workspace/pull/1518)
- Verify gid belongs to workspace when removing users from group by @zak39 in [#1520](https://github.com/arawa/workspace/pull/1520)
- Return 403 status when adding user to subgroup outside target workspace via OCS API by @zak39 in [#1551](https://github.com/arawa/workspace/pull/1551)
- Open the submenu when clicking workspace in left panel by @zak39 in [#1563](https://github.com/arawa/workspace/pull/1563)
- Show options when quota selected by @zak39 in [#1575](https://github.com/arawa/workspace/pull/1575)
- Verify users belong to workspace before removing them by @zak39 in [#1536](https://github.com/arawa/workspace/pull/1536)

### Docs

- Improve OCS API Documentation for edit function by @zak39 in [#1553](https://github.com/arawa/workspace/pull/1553)
- Add sponsoring section by @zak39 in [#1476](https://github.com/arawa/workspace/pull/1476)
- Update OpenAPI for OCS API Viewer (Swagger) by @zak39 in [#1571](https://github.com/arawa/workspace/pull/1571)
- Update CHANGELOG for v4.3.0 by @zak39 in [#1586](https://github.com/arawa/workspace/pull/1586)

## 4.2.1 - 2026-11-30

### Security

This release fixes 13 security vulnerabilities. We strongly recommend updating as soon as possible.

**High severity**

- Two OCS API endpoints that manage workspace groups now check that the user is allowed to use them ([GHSA-38v9-xj3r-9pv9](https://github.com/arawa/workspace/security/advisories/GHSA-38v9-xj3r-9pv9))
- Workspace Managers can no longer act on groups outside their own workspace ([GHSA-vhcm-9m7g-4vxm](https://github.com/arawa/workspace/security/advisories/GHSA-vhcm-9m7g-4vxm))
- Workspace Managers can no longer change user roles in other workspaces ([GHSA-5ffw-m684-fgf7](https://github.com/arawa/workspace/security/advisories/GHSA-5ffw-m684-fgf7))

**Medium severity**

- Workspace Managers can no longer change the members of, or delete, a Nextcloud group attached to their workspace when its name starts with "G-" ([GHSA-grfg-h99m-ccvx](https://github.com/arawa/workspace/security/advisories/GHSA-grfg-h99m-ccvx))
- Workspace Managers can no longer read the members, e-mail addresses and groups of other workspaces ([GHSA-hh7j-gf2p-8vqj](https://github.com/arawa/workspace/security/advisories/GHSA-hh7j-gf2p-8vqj))
- Error notifications no longer interpret their text as HTML ([GHSA-w852-qf39-qm5g](https://github.com/arawa/workspace/security/advisories/GHSA-w852-qf39-qm5g))

**Low severity**

- Workspace Managers can no longer tell which Nextcloud groups exist ([GHSA-4vmr-x4c6-32mg](https://github.com/arawa/workspace/security/advisories/GHSA-4vmr-x4c6-32mg))
- Wildcard characters in workspace names no longer leak which names exist or block valid names ([GHSA-2h36-5wq7-3mp6](https://github.com/arawa/workspace/security/advisories/GHSA-2h36-5wq7-3mp6))
- A new workspace no longer adopts existing groups that carry its group ids, members included ([GHSA-4jv9-rxhh-mccf](https://github.com/arawa/workspace/security/advisories/GHSA-4jv9-rxhh-mccf))
- Vulnerable third-party JavaScript packages are updated ([GHSA-83x6-wx52-hhm9](https://github.com/arawa/workspace/security/advisories/GHSA-83x6-wx52-hhm9))
- Error responses no longer disclose server paths and stack traces ([GHSA-pjgm-969f-h4q5](https://github.com/arawa/workspace/security/advisories/GHSA-pjgm-969f-h4q5))
- Workspace colors are now validated before they are stored ([GHSA-vpw2-fpg5-62h4](https://github.com/arawa/workspace/security/advisories/GHSA-vpw2-fpg5-62h4))
- The OCS API no longer tells whether a workspace exists, and a removed manager no longer keeps manager access ([GHSA-w6f9-9h56-rcq3](https://github.com/arawa/workspace/security/advisories/GHSA-w6f9-9h56-rcq3))

## [4.2.0] - 2026-02-05

### Added

- Backport: Add pagination for workspace list by @zak39 in https://github.com/arawa/workspace/pull/1547, [#1556](https://github.com/arawa/workspace/pull/1556), [#1554](https://github.com/arawa/workspace/pull/1554), [#1555](https://github.com/arawa/workspace/pull/1555), [#1560](https://github.com/arawa/workspace/pull/1560)
- Backport: Add support for German language by @zak39 in [#1491](https://github.com/arawa/workspace/pull/1491)

### Changed

- v4.2.0 by @zak39 in [#1615](https://github.com/arawa/workspace/pull/1615)
- Backport: Remove a space white in a message by @zak39 in [#1489](https://github.com/arawa/workspace/pull/1489)
- Backport: Resolve translation issues by @zak39 in [#1507](https://github.com/arawa/workspace/pull/1507)
- Backport: Show WM description on checkbox hover by @zak39 in [#1510](https://github.com/arawa/workspace/pull/1510)
- Backport: Fix wording in OCS API, CLI, log and web interface by @zak39 in [#1504](https://github.com/arawa/workspace/pull/1504)
- Backport: English wording(s) improvement by @zak39 in [#1524](https://github.com/arawa/workspace/pull/1524)
- Backport: Use a lighter color for "New workspace" button by @zak39 in [#1528](https://github.com/arawa/workspace/pull/1528)
- Backport: Set added group icon to 16px in action menu by @zak39 in [#1530](https://github.com/arawa/workspace/pull/1530)
- Backport: Increase the width of the role column by @zak39 in [#1532](https://github.com/arawa/workspace/pull/1532)
- Backport: Add new RequireExistingUsers attribute by @zak39 in [#1558](https://github.com/arawa/workspace/pull/1558)
- Backport: Replace "Delete user" with "Remove user" (more appropriate meaning) b/y @zak39 in [#](https://github.com/arawa/workspace/)pull/1593
- Backport: Update quota wording when editing workspace by @zak39 in [#1607](https://github.com/arawa/workspace/pull/1607)
- Backport: Clarify quota wording for unlimited vs limited cases by @zak39 in [#1612](https://github.com/arawa/workspace/pull/1612)
- Backport: Add translator comment for 'WM' abbreviation  by @zak39 in [#1511](https://github.com/arawa/workspace/pull/1511)

### Fixed

- Backport: Show email addresses in the options results after searching fo/r users by @zak39 in [#](https://github.com/arawa/)workspace/pull/1493
- Backport: Improve the time to display more than 1500 workspaces by @zak39 in [#1514](https://github.com/arawa/workspace/pull/1514)
- Backport: Fix typo in CSV structure message by @zak39 in [#1523](https://github.com/arawa/workspace/pull/1523)
- Backport: Verify gid belongs to workspace when removing user from group by @zak3/9 in [#](https://github.com/arawa/workspace/pull/)1526
- Backport: Move the workspace managers column content to the left by @zak39 in [#1531](https://github.com/arawa/workspace/pull/1531)
- Backport: Return 403 status when adding user to subgroup outside target workspac/e via OCS API  by @zak39 in [#](https://github.com/)arawa/workspace/pull/1559
- Backport: Open the submenu when clicking workspace in left panel by @zak39 in [#1567](https://github.com/arawa/workspace/pull/1567)
- Backport: Remove users from Workspace Manager after refreshing group view by @zak3/9 in [#](https://github.com/arawa/workspace/pull/)1589
- Backport: Replace spaceId with spacename in added group removal message by @zak3/9 in [#](https://github.com/arawa/workspace/pull/)1590
- Backport: Remove users from Workspace Manager after refreshing workspace view b/y @zak39 in [#](https://github.com/arawa/workspace/)pull/1591
- Backport: Show options when quota selected by @zak39 in [#1592](https://github.com/arawa/workspace/pull/1592)
- Backport: Set default workspace list limit to 25 by @zak39 in [#1597](https://github.com/arawa/workspace/pull/1597)
- Backport: Accept all characters in subgroup gid when adding users by @zak39 in [#1598](https://github.com/arawa/workspace/pull/1598)
- Backport: Validate gid special chars for subgroup when removing users by @zak39 in [#1608](https://github.com/arawa/workspace/pull/1608)
- Backport: Show user counter bubbles for workspaces in left sidebar by @zak39 in [#1609](https://github.com/arawa/workspace/pull/1609)
- Backport: Verify users belong to workspace before removing them by @zak39 in [#1550](https://github.com/arawa/workspace/pull/1550)
- Backport: Show email addresses in the options results after searching fo/r users by @zak39 in [#](https://github.com/arawa/)workspace/pull/1493
- Backport: Improve the time to display more than 1500 workspaces by @zak39 in [#1514](https://github.com/arawa/workspace/pull/1514)
- Backport: Fix typo in CSV structure message by @zak39 in [#1523](https://github.com/arawa/workspace/pull/1523)
- Backport: Verify gid belongs to workspace when removing user from group by @zak3/9 in [#](https://github.com/arawa/workspace/pull/)1526
- Backport: Move the workspace managers column content to the left by @zak39 in [#1531](https://github.com/arawa/workspace/pull/1531)
- Backport: Return 403 status when adding user to subgroup outside target workspac/e via OCS API  by @zak39 in [#](https://github.com/)arawa/workspace/pull/1559
- Backport: Open the submenu when clicking workspace in left panel by @zak39 in [#1567](https://github.com/arawa/workspace/pull/1567)
- Backport: Remove users from Workspace Manager after refreshing group view by @zak3/9 in [#](https://github.com/arawa/workspace/pull/)1589
- Backport: Replace spaceId with spacename in added group removal message by @zak3/9 in [#](https://github.com/arawa/workspace/pull/)1590
- Backport: Remove users from Workspace Manager after refreshing workspace view b/y @zak39 in [#](https://github.com/arawa/workspace/)pull/1591
- Backport: Show options when quota selected by @zak39 in [#1592](https://github.com/arawa/workspace/pull/1592)
- Backport: Set default workspace list limit to 25 by @zak39 in [#1597](https://github.com/arawa/workspace/pull/1597)
- Backport: Accept all characters in subgroup gid when adding users by @zak39 in [#1598](https://github.com/arawa/workspace/pull/1598)
- Validate gid special chars for subgroup when removing users by @zak39 in [#1608](https://github.com/arawa/workspace/pull/1608)
- Show user counter bubbles for workspaces in left sidebar by @zak39 in [#1609](https://github.com/arawa/workspace/pull/1609)

### Docs

- Backport: Update OpenAPI for OCS API Viewer (Swagger) by @zak39 in [#1572](https://github.com/arawa/workspace/pull/1572)
- Backport: Improve OCS API Documentation for edit function by @zak39 in [#1557](https://github.com/arawa/workspace/pull/1557)


## [4.1.0] - 2025-11-10

### Added

- Allow more chars in workspace name by @smarinier in [#1257](https://github.com/arawa/workspace/pull/1257)
- Display workspace count bubble on Home page by @zak39 in [#1218](https://github.com/arawa/workspace/pull/1218), [#1228](https://github.com/arawa/workspace/pull/1228)
- Create a new modal window to edit a workspace by @zak39 in [#1229](https://github.com/arawa/workspace/pull/1229), [#1233](https://github.com/arawa/workspace/pull/1233), [#1253](https://github.com/arawa/workspace/pull/1253), [#1239](https://github.com/arawa/workspace/pull/1239)
- Managing workspace with OCS API by @zak39 and @smarinier in [#1286](https://github.com/arawa/workspace/pull/1286), [#1409](https://github.com/arawa/workspace/pull/1409), [#1405](https://github.com/arawa/workspace/pull/1405), [#1323](https://github.com/arawa/workspace/pull/1323), [#1240](https://github.com/arawa/workspace/pull/1240), [#1406](https://github.com/arawa/workspace/pull/1406), [#1403](https://github.com/arawa/workspace/pull/1403), [#1219](https://github.com/arawa/workspace/pull/1219)

### Changed

- Reduce user search loading time by @zak39 in [#1251](https://github.com/arawa/workspace/pull/1251)
- Workspace Manager cannot remove himself from his Workspace by @zak39 in [#1386](https://github.com/arawa/workspace/pull/1386), [#1425](https://github.com/arawa/workspace/pull/1425)
- Add lighter contrast to the new workspace button for the light theme by @zak39 in [#1444](https://github.com/arawa/workspace/pull/1444)
- Add upper case letters to the words ‘Workspaces’ in the French translation by @dorianne-arawa in [#1207](https://github.com/arawa/workspace/pull/1207)
- Align the "Workspace Managers" column name to the right by @zak39 in [#1439](https://github.com/arawa/workspace/pull/1439)
- Capitalize "Workspace manager" to "Workspace Manager" in all workspaces page by @zak39 in [#1378](https://github.com/arawa/workspace/pull/1378)
- Center the "no users in space" message by @zak39 in [#1420](https://github.com/arawa/workspace/pull/1420)
- Change quota to bubble style by @zak39 in [#1293](https://github.com/arawa/workspace/pull/1293)
- Change the translation of 'G.E' to 'WM' in the user listing when adding them by @zak39 in [#1129](https://github.com/arawa/workspace/pull/1129)
- Complete the bottom border of the table header by @zak39 in [#1430](https://github.com/arawa/workspace/pull/1430)
- Create a duplicate group with a specific id by @smarinier in [#1301](https://github.com/arawa/workspace/pull/1301)
- Disable the avatar menu on the spaces page by @zak39 in [#1434](https://github.com/arawa/workspace/pull/1434)
- Fix typo nextcloud by @zak39 in [#1400](https://github.com/arawa/workspace/pull/1400)
- Harmonize the hover effect for the "Add a group" and "Create a workspace group" buttons by @zak39 in [#1121](https://github.com/arawa/workspace/pull/1121)
- Harmonize user select input with the added group select input by @zak39 in [#1216](https://github.com/arawa/workspace/pull/1216)
- Increase the contrast for the new workspace button by @zak39 in [#1435](https://github.com/arawa/workspace/pull/1435)
- Lighten quota bubble content by @zak39 in [#1448](https://github.com/arawa/workspace/pull/1448)
- Lighten the users list and user cards by @zak39 in [#1446](https://github.com/arawa/workspace/pull/1446)
- Limit workspace managers bubble to 10 users on Home page by @zak39 in [#1440](https://github.com/arawa/workspace/pull/1440)
- Load users asynchronously when viewing a workspace by @zak39 in [#1187](https://github.com/arawa/workspace/pull/1187)
- Move setting of quota to backend by @zak39 in [#1259](https://github.com/arawa/workspace/pull/1259)
- Nextcloud 28 is the minimal requirement for the 4.1.0 release by @zak39 in [#1418](https://github.com/arawa/workspace/pull/1418)
- Prevent a workspace manager from removing themselveses of a workspace by @zak39 in [#1401](https://github.com/arawa/workspace/pull/1401), [#1416](https://github.com/arawa/workspace/pull/1416)
- Remove bold formatting from action button names (Add users, create and add group) by @zak39 in [#1431](https://github.com/arawa/workspace/pull/1431)
- Replace French brand wordings with English equivalents by @Jerome-Herbinet in [#1182](https://github.com/arawa/workspace/pull/1182)
- Resize the user selection modal for screen widths less than 900px by @zak39 in [#1441](https://github.com/arawa/workspace/pull/1441)
- Set fixed width for the role column by @zak39 in [#1438](https://github.com/arawa/workspace/pull/1438)
- Show "no spaces" message when there are no spaces by @zak39 in [#1421](https://github.com/arawa/workspace/pull/1421)
- Show the translated error message for special character in the space name by @zak39 in [#1445](https://github.com/arawa/workspace/pull/1445)
- Translate error message for renaming a workspace by @zak39 in [#1162](https://github.com/arawa/workspace/pull/1162)
- Update fr.js for 2 error messages by @dorianne-arawa in [#1238](https://github.com/arawa/workspace/pull/1238)
- Update French translation on subgroup deletion by @zak39 in [#1377](https://github.com/arawa/workspace/pull/1377)
- v4.1.0 by @zak39 in [#1466](https://github.com/arawa/workspace/pull/1466)

### Fixed

- Check if a user belongs to a connected group by @zak39 in [#1130](https://github.com/arawa/workspace/pull/1130)
- Crash of workspace list with undefined quota by @smarinier in [#1242](https://github.com/arawa/workspace/pull/1242)
- Find users by email address by @zak39 in [#1454](https://github.com/arawa/workspace/pull/1454)
- Fix alignment issues in headers and rows by @smarinier in [#1243](https://github.com/arawa/workspace/pull/1243)
- Fix notification errors and special character handling in workspace names by @zak39 in [#1414](https://github.com/arawa/workspace/pull/1414)
- Fix: 'exist' wording (is exist -> does exist) by @smarinier in [#1142](https://github.com/arawa/workspace/pull/1142)
- Fix: GroupFolder changed getFolder  by @smarinier in [#1292](https://github.com/arawa/workspace/pull/1292)
- Fixing typo and wording on warning log by @ThibautPlg in [#1244](https://github.com/arawa/workspace/pull/1244)
- Get the quota after creating a workspace by @zak39 in [#1313](https://github.com/arawa/workspace/pull/1313)
- Harmonizing cross icon in user menu by @zak39 in [#1113](https://github.com/arawa/workspace/pull/1113)
- Move the user import information icon to be closer to the tab's title by @zak39 in [#1433](https://github.com/arawa/workspace/pull/1433)
- Remove subgroup with special characters in its name by @zak39 in [#1371](https://github.com/arawa/workspace/pull/1371)
- Search for groups to add to workspace on workspace page by @zak39 in [#1392](https://github.com/arawa/workspace/pull/1392)
- Show the correct data when editing a workspace by @zak39 in [#1376](https://github.com/arawa/workspace/pull/1376)
- Show the spacename in the space deletion modal by @zak39 in [#1432](https://github.com/arawa/workspace/pull/1432)

### Docs

- Add changes, fixes and features for Workspace version 4.1.0 to the CHANGELOG by @zak39 in [#1467](https://github.com/arawa/workspace/pull/1467)

## [4.0.6] - 2025-11-03

### Added

- v4.0.6 by @zak39 in [#1457](https://github.com/arawa/workspace/pull/1457)
- Backport: Add changelog for 4.0.6 by @zak39 in [#1461](https://github.com/arawa/workspace/pull/1461)

### Fixed

- Backport:  Take added groups into account in ACLs for stable4.0 by @zak39 in [#1383](https://github.com/arawa/workspace/pull/1383)
- Backport:  Remove files from groupfolders on the web server for stable4.0 by @zak39 in [#1384](https://github.com/arawa/workspace/pull/1384)
- Allow more mime types for CSV import by @smarinier in [#1426](https://github.com/arawa/workspace/pull/1426)

## [4.0.5] - 2025-08-24

### Fixed

- Can't add connected group from workspace menu by @smarinier in [#1353](https://github.com/arawa/workspace/pull/1353)
- Add connected group from "all workspace" list crash by @smarinier in [#1303](https://github.com/arawa/workspace/pull/1303)
- Optimize the response of the request when searching for groups by @smarinier in [#1304](https://github.com/arawa/workspace/pull/)1304
- Return false if a groupfolder is not found by @smarinier, @zak39 in [#1325](https://github.com/arawa/workspace/pull/1325)

## [4.0.4] - 2025-05-05

### Changed

- Make workspace available for Nextcloud 31 by @zak39 in [#1277](https://github.com/arawa/workspace/pull/1277)

### Fixed

- Fix infinite loading issue for users by @smarinier in [#1269](https://github.com/arawa/workspace/pull/1269)
- Optimize use of count users from groups by @smarinier in [#1273](https://github.com/arawa/workspace/pull/1273)

### Feature

- Database checker for workspace by @smarinier in [#1281](https://github.com/arawa/workspace/pull/1281)

## [4.0.3] - 2025-04-23

### Fixed

- Don't show old legacy local groups as connected groups by @smarinier in [#1220](https://github.com/arawa/workspace/pull/1220)
- Fix infinite loading problem in user list by @smarinier in [#1232](https://github.com/arawa/workspace/pull/1232)
- Backport: Fixing typo and wording on warning log by @zak39 in [#1247](https://github.com/arawa/workspace/pull/1247)
- Backport: connected groups with slashes by @zak39 in [#1222](https://github.com/arawa/workspace/pull/1222)
- Ignore inconsistencies in the groups and subgroups listing for a workspace by @smarinier in [#1231](https://github.com/arawa/workspace/pull/1231)
- Backport: Correcting Workspace naming in fr.json by @zak39 in [#1234](https://github.com/arawa/workspace/pull/1234)
- Backport: Remove duplicated users by @zak39 in [#1262](https://github.com/arawa/workspace/pull/1262)

### Changed

- Backport: Harmonize user select input with the added group select input by @zak39 in [#1217](https://github.com/arawa/workspace/pull/1217)
- Optimize user state for users in added groups by @smarinier in [#1203](https://github.com/arawa/workspace/pull/1203)
- Backport: Update fr.js for 2 error messages by @zak39 in [#1250](https://github.com/arawa/workspace/pull/1250)
- Backport: Reduce user search loading time by @zak39 in [#1252](https://github.com/arawa/workspace/pull/1252)
- Backport : Move set quota backend by @zak39 in [#1264](https://github.com/arawa/workspace/pull/1264)


## [4.0.2] - 2025-03-18

### Changed

- Backport: various translation corrections in the French version of the application by @zak39 in in [#1210](https://github.com/arawa/workspace/pull/1210) and [#1189](https://github.com/arawa/workspace/pull/1189)
- Backport: restores the display of an added group in the left menu when adding this group by @zak39 in [#1188](https://github.com/arawa/workspace/pull/1188)
- Backport: in the group or workspace management interface, the list of groups to which each user belongs is now arranged in alphabetical order by @zak39 in [#1200](https://github.com/arawa/workspace/pull/1200)
- The added group icon is now compatible with dark mode by @smarinier in [#1206](https://github.com/arawa/workspace/pull/1206)

### Fixed

- Backport: keep the focus on the user search input field when it opens, to quickly enter a search. by @zak39 in [#1205](https://github.com/arawa/workspace/pull/1205)
- Backport: Reduce loading time when searching for added groups by @zak39 in [#1193](https://github.com/arawa/workspace/pull/1193)
- Backport: Remove duplicate users request by @zak39 in #1196 and [#1191](https://github.com/arawa/workspace/pull/1191)
- Backport: Repair display name changes for workspace groups and subgroups in PostgreSQL by @zak39 in [#1198](https://github.com/arawa/workspace/pull/1198)
- When importing a .csv file, make sure it is closed after analyzing the separator type by @smarinier in [#1183](https://github.com/arawa/workspace/pull/1183)
- Determine if a user belongs to an added group by @smarinier in [#1202](https://github.com/arawa/workspace/pull/1202)

## [4.0.1] - 2025-02-18

### Fix

- Display an error message when special characters are used in the workspace name during renaming by @zak39 in https://github.com/arawa/workspace/pull/1125
- Hide disabled users when adding a connected group and when displaying the group by @zak39 in https://github.com/arawa/workspace/pull/1145, https://github.com/arawa/workspace/pull/1178,  https://github.com/arawa/workspace/pull/1146, https://github.com/arawa/workspace/pull/1161

### Changed

- Change the translation of 'G.E' to 'WM' in the user listing when adding them by @zak39 in https://github.com/arawa/workspace/pull/1143
- Harmonize the hover effect for the "Add a group" and "Create a workspace group" buttons by @zak39 in https://github.com/arawa/workspace/pull/1147
- Better handle some load errors by @smarinier in https://github.com/arawa/workspace/pull/1151
- Load manager avatars in asynchronously with workspaces by @smarinier in https://github.com/arawa/workspace/pull/1155
- Add user as workspace manager with workspace:create command, even if the workspace already exists by @smarinier in https://github.com/arawa/workspace/pull/1150


## [4.0.0] - 2025-01-23

### Features

- You can now use existing user groups (LDAP/AD or local) with Workspaces by @smarinier @zak39 in ([#905](https://github.com/arawa/workspace/pull/905))
- Import users in a workspace group from a CSV file by @acdmft in ([#872](https://github.com/arawa/workspace/pull/872))

### Fixes and Improvements

- Improving the loading time of the "all workspaces" page
- Reordering groups in the Workspace page  by @zak39 in ([#1075](https://github.com/arawa/workspace/pull/1075))
- Correctly remove user from WorkspacesManagers group when demoting by @zak39 in ([#980](https://github.com/arawa/workspace/pull/980))
- Hide modal window menu when there is an error message by @acdmft in ([#839](https://github.com/arawa/workspace/pull/839))
- Ensure groups is an array before try to access them by @solracsf in ([#849](https://github.com/arawa/workspace/pull/849))
- Repair the migration to the new group names of the 3.0.0 and 3.0.1 releases by @zak39 in ([#843](https://github.com/arawa/workspace/pull/843))
- Fix the namespaces of the Exception classes by @smarinier in ([#863](https://github.com/arawa/workspace/pull/863))
- Prevent duplicate users_oidc when searching users by their display name by @zak39 in ([#892](https://github.com/arawa/workspace/pull/892))
- Make the distinction between the page#index routes by @zak39 in ([#906](https://github.com/arawa/workspace/pull/906))
- Don't remove a user from a subgroup by @zak39 in ([#907](https://github.com/arawa/workspace/pull/907))
- Replace the CSS spinner by the Nextcloud spinner by @acdmft in ([#887](https://github.com/arawa/workspace/pull/887))
- Split the workspace list into SpaceItem and GroupItem components by @zak39 in ([#880](https://github.com/arawa/workspace/pull/880))
- Fixing a bug that prevented the creation of Workspaces and Workspaces groups when being logged for too long by @zak39 in ([#1066](https://github.com/arawa/workspace/pull/1066), [#1080](https://github.com/arawa/workspace/pull/1080) , [#1081](https://github.com/arawa/workspace/pull/1081), [#1082](https://github.com/arawa/workspace/pull/1082))
- And many others: see here

### Chores

- Updating NPM and PHP dependencies, changelog, readme

### Contributors

Thanks to [zak#39](https://github.com/zak39), [smarinier](https://github.com/smarinier), [acdmft](https://github.com/acdmft), [solracsf](https://github.com/solracsf).

## [3.3.2] - 2024-12-18

### Misc

- Create release 3.3.2 and compatible with Nc30 by @zak39 in [#1103](https://github.com/arawa/workspace/pull/1103)
- Add information about v3.3.2 in the CHANGELOG by @zak39 in [#1104](https://github.com/arawa/workspace/pull/1104/)

## [3.3.1] - 2024-12-06

### Misc

- Create release 3.3.1 by @zak39 in [#1100](https://github.com/arawa/workspace/pull/1100)
- Rebuild sources to correctly build JavaScript and Vue

## [3.3.0] - 2024-12-05

### Added

- Backport: Implement user import from CSV in Workspace by @zak39 in [#1096](https://github.com/arawa/workspace/pull/1096)

### Misc

- Init 3.3.0 by @zak39 in [#1097](https://github.com/arawa/workspace/pull/1097)
- Update the CHANGELOG for the RELEASE 3.3.0 by @zak39 in [#1098](https://github.com/arawa/workspace/pull/1098)
- Add links to compare between v3.3.0 and the main branch and 3.2.5 by @zak39 in [#1099](https://github.com/arawa/workspace/pull/1099)

## [3.2.5] - 2024-11-18

### Added

- Add warning about compatibility with groupfolders for Nextcloud AppStore ( [#1090](https://github.com/arawa/workspace/pull/1090) )
- Backport: warning message about compatibility groupfolders/1089/stable3.2 ( [#1091](https://github.com/arawa/workspace/pull/1091) )
- Create release 3.2.5 ( [#1092](https://github.com/arawa/workspace/pull/1092) )

## [3.2.4] - 2024-11-14

### Fixed

- Backport: Allow the Workspace Manager to attach a group to a workspace ( [#1085](https://github.com/arawa/workspace/pull/1085) )
- Create the 3.2.4 release ( [#1086](https://github.com/arawa/workspace/pull/1086) )

## [3.2.3] - 2024-10-16

### Added

- Backport: create api attach group to workspace ( [#1067](https://github.com/arawa/workspace/pull/1067) )
- Create release 3.2.3 ( [#1069](https://github.com/arawa/workspace/pull/1069) )


## [3.2.2] - 2024-09-10

### Fixed

- Backport: when listing workspaces, ignore group folders when they no longer exist ( [#1056](https://github.com/arawa/workspace/pull/1056) )
- Backport: when listing workspaces, ignore user groups that no longer exist ( [#1058](https://github.com/arawa/workspace/pull/1058) )

## [3.2.1] - 2024-09-03

### Added

- Added capability to get the release of the workspace ( [#1047](https://github.com/arawa/workspace/pull/1047) )

### Changed

- Updated link to user documentation in the Nextcloud app store ( [#1039](https://github.com/arawa/workspace/pull/1039) )
- Bumped the version to 3.2.1 ( [#1050](https://github.com/arawa/workspace/pull/1050) )
- Update documentation and remove upgrade guideline section ( ([#1052](https://github.com/arawa/workspace/pull/1052)) )

### Fixed

- Fixed response format to JSONResponse ( [#1048](https://github.com/arawa/workspace/pull/1048) )

## [3.2.0] - 2024-06-04

### Added

- Update the changelog for stable3.2 ( [#1006](https://github.com/arawa/workspace/pull/1006) )
- Update to 3.2.0 and compatible with NC29 ( [#1005](https://github.com/arawa/workspace/pull/1005) )
- Create occ command to import and create workspace (created multiple workspaces, assign 1 Workspace Manager to each by email or ID, set a quota) and optimization of workspaces listing - backport version ( #1003 ) - Feature sponsored by the CNRS
- Errors in the namespace for a few Exceptions ( [#1002](https://github.com/arawa/workspace/pull/1002) )

## [3.1.0] - 2024-05-20

### Fixed

* Preventing accidental deletion of the SPACE-GE ( [981](https://github.com/arawa/workspace/pull/981), [982](https://github.com/arawa/workspace/pull/982), [983](https://github.com/arawa/workspace/pull/983), [985](https://github.com/arawa/workspace/pull/985), [987](https://github.com/arawa/workspace/pull/987) )
* New Workspace 3.1.0 release [988](https://github.com/arawa/workspace/pull/988)

## [3.0.6] - 2024-04-4

### Fixed

- Reapply the highlight for new members when they are added to a workspace ( [#948](https://github.com/arawa/workspace/pull/948) )
- Fixed of a bad renaming for a workspace (ex: rename a workspace from plural to single or inversely ) ( [#949](https://github.com/arawa/workspace/pull/949) )
- Add an arrow in the create group field ( [#950](https://github.com/arawa/workspace/pull/950) )
- Prevent a user from being removed from a workspace if he/she is a space manager for another workspace ( [#951](https://github.com/arawa/workspace/pull/951) )
- Take into account the limitation of searches between members of the same group, except for specific groups ( [#953](https://github.com/arawa/workspace/pull/953) )

## [3.0.5] - 2024-03-04

### Changed

- Workspace release 3.0.5 and making it available for nc28 ( [#919](https://github.com/arawa/workspace/pull/919) )

## [3.0.4] - 2023-12-11

### Fixed

- Backport/fix delete a user when adding him to another group/907 ( [#908](https://github.com/arawa/workspace/pull/908) )

### Changed

- Backport/inform users refresh browser/911/stable3.0 ( [#912](https://github.com/arawa/workspace/pull/912) )

## [3.0.3] - 2023-07-20

- Compatible with Nextcloud 27 ( [#884](https://github.com/arawa/workspace/pull/884) )

## [3.0.2] - 2023-06-26

### Fixed

- Backport/update to 3.0.0/stable3.0 ( [#868](https://github.com/arawa/workspace/pull/868) )
- Fix/remove space issue/stable3.0 ( [#840](https://github.com/arawa/workspace/pull/840))
- Hotfix/ingore guest virtual group upgrade300/stable3.0 ( [#848](https://github.com/arawa/workspace/pull/848) )
- Backport/ignore virtual groups/stable3.0 ( [#867](https://github.com/arawa/workspace/pull/867) )
- Backport/rename workspace for 3.x.x/stable3.0 ( [#866](https://github.com/arawa/workspace/pull/866) )
- Get SPACE-GE and SPACE-U groups only ( [#858](https://github.com/arawa/workspace/pull/858) )

## [3.0.1] - 2023-05-26

### Fixed

- Hotfix/update change groupsname/834/stable3.0 ( [#835](https://github.com/arawa/workspace/pull/835) )
- Fix workspace removal issue ( [#838](https://github.com/arawa/workspace/pull/838))
- fix(php): Move the V300 constant ( [#841](https://github.com/arawa/workspace/pull/841) )
- Ignore guest virtual group ( [#847](https://github.com/arawa/workspace/pull/847) )
- Get SPACE-GE and SPACE-U groups only ( [#858](https://github.com/arawa/workspace/pull/858) )
- fix(Vue,Php): Rename the groups with the spacename ( [#860](https://github.com/arawa/workspace/pull/860) )

## [3.0.0] - 2023-05-25

### Added

- npm: Bump @nextcloud/vue from 5.4.0 to 7.4.0 ( [#666](https://github.com/arawa/workspace/pull/666) )
- NcModal component to delete a workspace ( [#774](https://github.com/arawa/workspace/pull/774) )
- Experiment/change user group ( [#663](https://github.com/arawa/workspace/pull/663) )

### Changed

- Create the register function ( [#649](https://github.com/arawa/workspace/pull/649) )
- Fix the pattern to check special char ( [#648](https://github.com/arawa/workspace/pull/648) )
- Replace constants ( [#589](https://github.com/arawa/workspace/pull/589))
- replace vue-notification by @nextcloud/dialogs ( [#798](https://github.com/arawa/workspace/pull/798) )
- Remove the space id in the title ( [#794](https://github.com/arawa/workspace/pull/794) )
- replace vue-notification by @nextcloud/dialogs ( [#798](https://github.com/arawa/workspace/pull/798) )
- Change the translation in workspace ( [#808](https://github.com/arawa/workspace/pull/808) )
- Add 5s to notifications in a few places ( [#814](https://github.com/arawa/workspace/pull/814) )
- Refactor Home.vue component ( [#817](https://github.com/arawa/workspace/pull/817) )
- Refactor to be compatible with php8.0 ( [#818](https://github.com/arawa/workspace/pull/818) )

### Fixed

- Bugfix npm test ( [#637](https://github.com/arawa/workspace/pull/637) )
- Re-add the translating of the "admin" ( [#662](https://github.com/arawa/workspace/pull/662) )
- Filter the groupfolderId ( [#661](https://github.com/arawa/workspace/pull/661) )
- Change the index from Nextcloud 25 ( [#681](https://github.com/arawa/workspace/pull/681) )
- Prevent duplicate spacename rename ( [#781](https://github.com/arawa/workspace/pull/781) )
- Prevent the duplication of group ( [#782](https://github.com/arawa/workspace/pull/782) )
- Replace the plus by a dot ( [#784](https://github.com/arawa/workspace/pull/784) )
- Fix/rename group ( [#799](https://github.com/arawa/workspace/pull/799) )
- Fix/modal window hide ( [#801](https://github.com/arawa/workspace/pull/801) )
- Define a parameter for the spacename var ( [#737](https://github.com/arawa/workspace/pull/737) )

## [2.0.1] - 2023-03-03

### Fixed

- Fix/set parameter spacename/737/stable25 ( [#738](https://github.com/arawa/workspace/pull/738) )

### Changed

- chore(): remove @noCSRFRequired tokens from controllers ( [#745](https://github.com/arawa/workspace/pull/745) )

## [2.0.0] - 2023-02-06

### Added

- npm: Bump @nextcloud/vue from 5.4.0 to 7.4.0 ( [#666](https://github.com/arawa/workspace/pull/666) )
- Add coding standard ( [#624](https://github.com/arawa/workspace/pull/624) )
- Init the .editorconfig file ( [#625](https://github.com/arawa/workspace/pull/625) )

### Changed

- Create the register function ( [#649](https://github.com/arawa/workspace/pull/649) )
- Fix the pattern to check special char ( [#648](https://github.com/arawa/workspace/pull/648) )
- Replace constants ( [#589](https://github.com/arawa/workspace/pull/589))
- Backport : Disable the conversion feature - stable25 ( [#704](https://github.com/arawa/workspace/pull/704) )

### Chore

- npm: bump vue and vue-template-compiler ( [#591](https://github.com/arawa/workspace/pull/591) )
- npm: bump @nextcloud/stylelint-config from 2.2.0 to 2.3.0 ( [#595](https://github.com/arawa/workspace/pull/595) )
- npm: bump jest-environment-jsdom from 29.0.3 to 29.3.1 ( [#613](https://github.com/arawa/workspace/pull/613) )
- npm: bump jest from 29.0.3 to 29.3.1 [#613](https://github.com/arawa/workspace/pull/614)
- npm: bump loader-utils from 1.4.0 to 1.4.2 ( [#621](https://github.com/arawa/workspace/pull/621) )
- npm: bump jsdom from 20.0.0 to 20.0.3 ( [#622](https://github.com/arawa/workspace/pull/622) )
- npm: bump decode-uri-component from 0.2.0 to 0.2.2 ( [#628](https://github.com/arawa/workspace/pull/628) )
- Composer: Bump phpunit/phpunit from 9.5.24 to 9.5.27 ( [#634](https://github.com/arawa/workspace/pull/634) )
- npm: bump core-js from 3.25.2 to 3.27.1 ( [#646](https://github.com/arawa/workspace/pull/646) )
- npm: bump @nextcloud/axios from 2.0.0 to 2.3.0 ( [#636](https://github.com/arawa/workspace/pull/636) )
- npm: bump @nextcloud/webpack-vue-config from 5.3.0 to 5.4.0 ( [#652](https://github.com/arawa/workspace/pull/652) )
- chore(): Replace OCP's christophwurst by Nextcloud ( [#654](https://github.com/arawa/workspace/pull/654) )
- chore(): Add informations about the release PHP ( [#655](https://github.com/arawa/workspace/pull/655) )
- Replace ILogger by LoggerInterface ( [#656](https://github.com/arawa/workspace/pull/656) )
- chore(MD): Change the groupfolder release to 9.2.0 ( [#665](https://github.com/arawa/workspace/pull/665) )

### Fixed

- Bugfix npm test ( [#637](https://github.com/arawa/workspace/pull/637) )
- Re-add the translating of the "admin" ( [#662](https://github.com/arawa/workspace/pull/662) )
- Filter the groupfolderId ( [#661](https://github.com/arawa/workspace/pull/661) )
- fix(Vue): Change the index from Nextcloud 25 ( [#683](https://github.com/arawa/workspace/pull/683) )

## [1.3.1] - 2022-12-29

### Fixed

- Fix the deletion of a group after groupfolder converting to workspace ( [#644](https://github.com/arawa/workspace/pull/644) )

## [1.3.0] - 2022-12-23

### Added

- Add Czech localization([#541](https://github.com/arawa/workspace/pull/541) & [#542](https://github.com/arawa/workspace/pull/542) )
- Limiting user search ( [#631](https://github.com/arawa/workspace/pull/631) )

### Chore

- bump @nextcloud/l10n from 1.4.1 to 1.6.0 ( [#494](https://github.com/arawa/workspace/pull/494) )
- bump jsdom from 19.0.0 to 20.0.0 #514 ( [#514](https://github.com/arawa/workspace/pull/514) )
- npm: bump prettier from 2.6.2 to 2.7.1 ( [#513](https://github.com/arawa/workspace/pull/513) )
- bump vue and vue-template-compiler ( [#524](https://github.com/arawa/workspace/pull/524) )
- bump jest-environment-jsdom from 28.1.0 to 29.0.3 ( [#562](https://github.com/arawa/workspace/pull/562) )
- bump jest from 28.1.0 to 29.0.3 ( [#563](https://github.com/arawa/workspace/pull/563) )
- bump babel-jest from 28.1.0 to 29.0.3 ( [#564](https://github.com/arawa/workspace/pull/564) )
- bump @nextcloud/axios from 1.10.0 to 2.0.0 ( [#565](https://github.com/arawa/workspace/pull/565) )

### Changed

- Refactoring the creation workspace part ( [#609](https://github.com/arawa/workspace/pull/609) )
- Refactorised the converting groupfolders to workspace ( [#633](https://github.com/arawa/workspace/pull/633) )

### Style 

- Change the settings button ( [#504](https://github.com/arawa/workspace/pull/504) )

## [1.2.3] - 2022-10-28

### Changed

- Comment the convert feature ( [#604](https://github.com/arawa/workspace/pull/604) )

## [1.2.2] - 2022-08-19

### Chore

- Update the readme ( [#535](https://github.com/arawa/workspace/pull/535) )
- Update the info.xml and extend the app for NC24 ( [#356](https://github.com/arawa/workspace/pull/536) )

## [1.2.1] - 2022-06-24

### Fixed

- Prevent the blank into the start or end when creating space ( [#517](https://github.com/arawa/workspace/pull/517) )

## [1.2.0] - 2022-05-04

### Added

- Searching users by email, name or uid ( [#468](https://github.com/arawa/workspace/pull/468) )

### Fixed

- Translating error message creating space ( [#421](https://github.com/arawa/workspace/pull/423) )
- Rounding of the qyota on the front-end ( [#453](https://github.com/arawa/workspace/pull/453) )
- A user who is a GE can create groups ( [#473](https://github.com/arawa/workspace/pull/473) )
- Move the creating space block above the spaces list ( [#424](https://github.com/arawa/workspace/pull/424) )
- Runing the workspace with php8 ( [#439](https://github.com/arawa/workspace/pull/439) )
- Print the right quota ( [#480](https://github.com/arawa/workspace/pull/480) )


## [1.1.0] - 2022-04-01

### Added

- Import groupfolders and convert them into spaces ( [#380](https://github.com/arawa/workspace/pull/380) )

## [1.0.0] - 2022-02-16

- Create, Read, Update, Delete a Workspace
- Manage users and add them to workspaces
- Define users' roles (GeneralManager and WorkspacesManager)


[Unreleased]: https://github.com/arawa/workspace/compare/v4.5.0...main
[4.5.0]: https://github.com/arawa/workspace/compare/v4.4.1...4.5.0
[4.4.1]: https://github.com/arawa/workspace/compare/v4.4.0...4.4.1
[4.4.0]: https://github.com/arawa/workspace/compare/v4.3.1...4.4.0
[4.3.1]: https://github.com/arawa/workspace/compare/v4.3.0...4.3.1
[4.3.0]: https://github.com/arawa/workspace/compare/v4.2.0...4.3.0
[4.2.0]: https://github.com/arawa/workspace/compare/v4.1.0...4.2.0
[4.1.0]: https://github.com/arawa/workspace/compare/v4.0.6...4.1.0
[4.0.6]: https://github.com/arawa/workspace/compare/v4.0.5...4.0.6
[4.0.5]: https://github.com/arawa/workspace/compare/v4.0.4...4.0.5
[4.0.4]: https://github.com/arawa/workspace/compare/v4.0.3...4.0.4
[4.0.3]: https://github.com/arawa/workspace/compare/v4.0.2...4.0.3
[4.0.2]: https://github.com/arawa/workspace/compare/v4.0.1...4.0.2
[4.0.1]: https://github.com/arawa/workspace/compare/v4.0.0...4.0.1
[4.0.0]: https://github.com/arawa/workspace/compare/v3.3.2...4.0.0
[3.3.2]: https://github.com/arawa/workspace/compare/v3.3.1...3.0.2
[3.3.1]: https://github.com/arawa/workspace/compare/v3.3.0...3.0.1
[3.3.0]: https://github.com/arawa/workspace/compare/v3.2.5...3.0.0
[3.2.5]: https://github.com/arawa/workspace/compare/v3.2.4...3.2.5
[3.2.4]: https://github.com/arawa/workspace/compare/v3.2.3...3.2.4
[3.2.3]: https://github.com/arawa/workspace/compare/v3.2.2...3.2.3
[3.2.2]: https://github.com/arawa/workspace/compare/v3.2.1...3.2.2
[3.2.1]: https://github.com/arawa/workspace/compare/v3.2.0...3.2.1
[3.2.0]: https://github.com/arawa/workspace/compare/v3.1.0...3.2.0
[3.1.0]: https://github.com/arawa/workspace/compare/v3.0.6...3.1.0
[3.0.6]: https://github.com/arawa/workspace/compare/v3.0.5...3.0.6
[3.0.5]: https://github.com/arawa/workspace/compare/v3.0.4...3.0.5
[3.0.4]: https://github.com/arawa/workspace/compare/v3.0.3...3.0.4
[3.0.3]: https://github.com/arawa/workspace/compare/v3.0.2...3.0.3
[3.0.2]: https://github.com/arawa/workspace/compare/v3.0.1...3.0.2
[3.0.1]: https://github.com/arawa/workspace/compare/v3.0.0...3.0.1
[3.0.0]: https://github.com/arawa/workspace/compare/v2.0.1...3.0.0
[2.0.1]: https://github.com/arawa/workspace/compare/v2.0.0...2.0.1
[2.0.0]: https://github.com/arawa/workspace/compare/v1.3.1...2.0.0
[1.3.1]: https://github.com/arawa/workspace/compare/v1.3.0...1.3.1
[1.3.0]: https://github.com/arawa/workspace/compare/v1.2.3...1.3.0
[1.2.3]: https://github.com/arawa/workspace/compare/v1.2.2...1.2.3
[1.2.2]: https://github.com/arawa/workspace/compare/v1.2.1...1.2.2
[1.2.1]: https://github.com/arawa/workspace/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/arawa/workspace/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/arawa/workspace/compare/v1.0.1...v1.1.0
[1.0.0]: https://github.com/arawa/workspace/releases/tag/v1.0.0
