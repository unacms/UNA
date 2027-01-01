# Import an MJML email

Use **Import MJML** on the Email templates page in Studio or in the visual editor for an email campaign. Choose a standalone UTF-8 file from a trusted source. Import replaces the editor contents. Review the result before saving.

UNA uses MRML, a WebAssembly implementation of MJML, to compile the file in the browser when you select it. Unsupported components or parser warnings stop the import. The form saves HTML. Keep your MJML source separately for the next import. Resolve any `mj-include` elements before importing. The browser compiler cannot read additional files.

## Site template

Place `{content}` once in the body where the individual email goes. Place `{unsubscribe}` in text where UNA should insert its unsubscribe link. The visual editor replaces `{content}` with the existing message placeholder. The code editor splits the document at the same position and retains the document head.

```xml
<mjml>
  <mj-body>
    <mj-section>
      <mj-column>
        <mj-text>{content}</mj-text>
        <mj-text>{unsubscribe}</mj-text>
      </mj-column>
    </mj-section>
  </mj-body>
</mjml>
```

## Email campaign

Use `{unsubscribe_url}` as the destination of a link. Keep the compiled campaign within the existing 65,535-byte body limit. Large campaigns may need fewer sections.

```xml
<mjml>
  <mj-body>
    <mj-section>
      <mj-column>
        <mj-text>Hello {account_name}</mj-text>
        <mj-button href="{unsubscribe_url}">Unsubscribe</mj-button>
      </mj-column>
    </mj-section>
  </mj-body>
</mjml>
```

The visual editors convert layouts into editable GrapesJS components. Sanitization, editor conversion and each recipient's email client can affect the result. Check columns, fonts, responsive rules and link destinations in a test email before sending a campaign.

## Local assets

The regular UNA build publishes MRML and DOMPurify. Serve the compiler’s .wasm file with the application/wasm media type. To rebuild them alone after installing dependencies, run `yarn build:mjml` at the repository root. Existing templates, campaigns, the mail queue and scheduled sends need no compilation service.
