# Email automation

Automator is a preview module. Install it on a test site and open **Studio → Email automation**. Both rules start off. They run independently every five minutes when the site's cron is running.

| Setting | Effect |
| --- | --- |
| Welcome | Send one email after the chosen number of days since sign-up. This is independent of account confirmation and the site's immediate welcome letter. |
| Reminder | Send one reminder after the chosen number of days since the last sign-in. A new sign-in starts a new interval. An account that has never signed in receives no reminder. |
| Maximum accounts | Check up to this many accounts per rule per run, including skipped accounts. The default is 10 and the range is 1 to 100. |

Enter a whole number of days from 1 to 9999, or 0 to turn a rule off. A day is 24 hours. When cron first observes a new delay, it sets the starting point. It skips deadlines that have already passed. Deadlines in that exact second are eligible on the next run. A shorter delay can skip deadlines and a longer delay never replays previously processed events. Run cron after disabling a rule before reenabling it at the same delay.

Only accounts with a confirmed address, newsletter consent and an active system profile qualify. Locked accounts are skipped. A reminder is skipped if a later sign-in has replaced the event or if activity records or sessions indicate a recent visit. Skipped events are consumed. An account that opts in later will not get an old welcome letter.

## Delivery and testing

Review both letters in Studio's email templates before enabling them. Keep the standard footer with the `{unsubscribe}` marker. An invalid template stops its rule before the event is claimed. The other rule still runs and cron reports the failure. The English and Russian templates use the recipient's language.

The module uses UNA's email queue. Each new letter is bound to its original account. A changed address, missing account, suspended or missing system profile, lock, loss of confirmation or withdrawal of newsletter consent before dispatch cancels that letter. Turning a rule off stops new scheduling. It leaves already queued letters in the queue. The queue accepts one address per letter, up to its 64-character column limit.

The module stores the last timestamp and account ID per rule. A conditional update claims each event before queue insertion, even when workers overlap. This favors avoiding duplicates. An interruption after the claim can lose that letter. A failed insertion raises a cron error. Check the queue and cron log before any manual resend.

To test on an isolated install, use a local mail catcher and a confirmed test subscriber. Run the `AutomatorTest` and `SubscriberQueueTest` integration cases with Automator enabled. They use artificial timestamps and intercept the mail transport. Verify that a new sign-in can trigger another reminder and that opting out before dispatch cancels a queued letter.
