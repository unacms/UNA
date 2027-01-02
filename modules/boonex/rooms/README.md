# Rooms (Preview)

Rooms adds a Home block and a directory at `/rooms` for members on the UNA website. The directory only lists rooms created here. Messenger chats, personal calls and participants in those calls never populate it.

## Set up

1. Install Messenger and configure a reachable LiveKit server. Enable calls and allow calls outside private chats. A site that restricts calls to private chats should leave that restriction on and skip Rooms.
2. Install Rooms. In Studio, check the membership permissions to create and join video conferences in Messenger.
3. Use Pages to place the Home block and Navigation to position the Rooms link. Keep page and block caching off because the directory checks the active profile and issues form tokens.
4. Use Rooms settings to choose the number of rooms on Home and in the directory. The defaults are 5 and 24. Each request returns at most 48 rooms.

## Check with two member profiles

- Create a room from Home. The camera and microphone start off. In a second browser, open All rooms. Select the host to join. The host must be visible to the visitor and allow contact.
- Leaving as a visitor keeps the listing available. Leaving as the host removes it. The host can also remove a listing from the directory.
- The browser renews the listing every 40 seconds while connected. An abandoned listing expires after two minutes. A new room after expiry has a new address.
- Removing a listing stops new joins through UNA. It does not evict participants or revoke credentials already issued by LiveKit. A browser presence signal is not server verification of attendance.

The directory is for UNA web. It does not add app navigation, invitations, scheduled meetings or recordings.
