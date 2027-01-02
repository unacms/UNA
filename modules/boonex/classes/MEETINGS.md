# Class meetings

A meeting belongs to a single class. An enrolled administrator of the class context starts or rejoins the meeting as a moderator. Other current members who can view the class can join as viewers while a moderator is present. UNA checks the current profile, membership and class availability each time. An open class page alone does not start a meeting.

## Setup

1. Use a [BigBlueButton server](https://docs.bigbluebutton.org/development/api/) that accepts SHA-256 checksums, role-based joins and XML join responses. The client and API must share the same HTTPS origin.
2. Define `BX_CLASSES_BBB_API_URL` and `BX_CLASSES_BBB_SECRET` in private site configuration, for example in `inc/header.inc.php`. Use the complete API base URL ending in `/bigbluebutton/api`. Load the secret from the server's secret store. Keep it out of the repository, browser and logs. Without both settings the block stays hidden.
3. In Studio, open the class view in Pages and check the **Class meeting** block. Leave its cache lifetime at zero. Move or disable it there as needed. The block is available on UNA web pages.

## Verification

Open a class as a course administrator and start a meeting. Join from a second browser as an enrolled learner. Verify the two roles in BigBlueButton. End the meeting, check that the learner sees the waiting message and start another meeting. Check that guests, nonmembers and learners with unmet prerequisites cannot enter.

The conferencing provider receives the class title, a site-specific meeting identifier, the joining profile's display name and numeric ID, and its meeting role. Recording is disabled on creation. Membership changes affect future joins. Use the meeting controls to remove a participant already connected. Configure only a trusted server and review site privacy notices before enabling the integration.
