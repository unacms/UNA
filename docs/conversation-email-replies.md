# Reply to private messages by email

The feature is off by default. A site can route replies through a trusted local
mail gateway. A reply posts to everyone in the conversation as the profile
that received the notification, even if the member has since switched profiles.

## Set up delivery

1. Reserve a receiving domain for one UNA installation. Route mail for
   `reply+<32 lowercase hex digits>` to the gateway. Preserve the entire
   envelope address including the part after the plus sign.
2. Configure `UNA_CONVOS_REPLY_DOMAIN` with the bare domain, for example
   `replies.example.org`, in the web, queue worker and delivery environments.
   Make sure the sending service preserves the per-message Reply-To header.
3. Have the gateway verify the **exact sending mailbox** using a trusted identity
   provider or an authenticated submission account authorized for that address.
   UNA compares addresses case-insensitively. Keep aliases and plus tags intact.
   The From header, envelope sender, a domain check alone or authentication
   headers supplied by the sender are insufficient. If mailbox verification is
   unavailable, leave the feature disabled.
4. Reject automated messages, mailing lists, forwards, bounces and ambiguous
   identities at the gateway. Decode the new plain text, excluding signatures,
   quoted history and attachments. Reject a message if the new text cannot be
   isolated safely.
5. Run the following command once per accepted delivery from the UNA root as
   the site's restricted worker user. Pass one UTF-8 JSON object of at most
   65,536 bytes on standard input. Keep addresses and message text out of
   command arguments and logs.

```sh
php modules/boonex/convos/reply.php
```

```json
{
  "recipient": "reply+0123456789abcdef0123456789abcdef@replies.example.org",
  "authenticated_sender": "reader@example.org",
  "automated": false,
  "text": "Thanks for the update."
}
```

Only the trusted gateway may populate those fields. Never expose this command
as an HTTP handler or pipe sender-provided JSON to it. The command accepts
decoded deliveries. It does not receive SMTP or parse raw MIME.

## Check the result

Send a new private message between two test profiles. Confirm that the
recipient sees a unique Reply-To address, that a reply appears once under
the right profile and that the next notification has a new address. Check
both immediate and queued notifications. Sites with customized templates
can copy the `email_reply` and `site_reply` conditions from the module's
English language file. Existing custom translations are preserved.

An address expires seven days after UNA creates the notification. Delivery
consumes the matching address before posting, including when access has
changed. The receiver checks the mailbox, account, conversation participants
and posting permissions again. Exit status 0 indicates a posted reply.
Quarantine failures for review, without sending an automatic reply. The
member can always use the site subject to current permissions.

To disable delivery, stop the gateway and remove the variable from all three
environments. Keep the gateway stopped until outstanding addresses expire
if you plan to reuse the same domain.
