# Appointments preview

This optional UNA web module lets a professional publish a time for a service and lets one member reserve it. The provider collects the price at the appointment. UNA does not charge a card, verify payment, issue a refund or send a reminder. Use the schedule to check for changes.

## Set up in Studio

1. Install **Appointments**. The preview adds an Appointments page and a site navigation item for signed-in members.
2. In Permissions, assign **Offer appointments** to the memberships that can publish availability. Assign **Book appointments** to the memberships that can book. Both permissions are initially available to standard members and staff. Removing permission stops new activity. The two participants can still cancel their own upcoming appointments.
3. Check the site currency before publishing. Each offer keeps the currency and fee displayed when it was created, even if the site changes its currency. The fee accepts up to two decimal places and either a decimal point or a comma. Omit thousands separators.

## Offer and reserve a time

Choose **Offer a time**. Enter the service, local start time, time zone, duration in minutes and fee. Use a general service description. Members who can view and contact the provider can see it. Keep personal client information out of the description.

A local time that does not exist or occurs twice when the clocks change cannot be published. Choose another time. Durations are elapsed minutes. The schedule shows both the viewer's time and the original time with the provider's time zone and offset.

Choose **Book appointment** under **Available times** to reserve a time immediately. The slot disappears from availability and appears in both profiles' **My schedule**. No one else sees the booking in the directory. A profile cannot take overlapping appointments, including times it offers as a provider. Adjacent times are allowed.

## Cancel or change a time

Before the start, the provider can remove an open offer and either participant can cancel a booking. A stale removal request cannot cancel a newly booked slot. Check **Past and cancelled** for the result. A cancelled appointment stays closed. To offer the time again, publish a new slot.

A change in contact permissions can hide the other participant's profile link. The cancellation control stays available. When the enabled module receives a profile deletion alert it removes slots involving that profile. Uninstalling removes the schedule.
