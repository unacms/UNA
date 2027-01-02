# Build extra Tailwind utilities on a trusted host

Use this optional workflow when a custom page needs static Tailwind utilities missing from the stock build and the site has PHP but no Node installation. It uses the existing **Active Tailwind build** setting. Nothing runs on page load. No new account, public endpoint or application secret is required.

## Prepare the builder

Use a clean UNA checkout at the **same revision** as the site, with the root JavaScript dependencies installed from the lockfile. Give the builder no site database, site configuration or member files. Run the worker as an unprivileged account. Its output is site-wide CSS, so use only a host you trust to change the appearance of the site and Studio.

Configure an SSH host alias called `una-css` with a verified host key and a dedicated key. Restrict its authorized key on the build host to the compiler command in that checkout. For example, use this prefix before the public key, adjusting both paths for the host.

```text
restrict,command="cd /srv/una && /usr/bin/node scripts/tailwind-compiler.js"
```

The key stays with the operator. The worker takes JSON on standard input and produces JSON on standard output. It uses the existing Tailwind CLI, source scan, plugins and safelist. Supply no paths, executable code or configuration in the request.

## Build and activate

1. On the site, prepare a local HTML fragment containing only the extra classes you want. For example, `<div class="mt-36 w-11/12 md:hover:text-blue-500"></div>`. Use HTML without personal data. Static class names can themselves contain identifiers. Do not use private page exports. The extractor reads class attributes, drops duplicates, sorts the result and rejects unsupported syntax such as arbitrary values, URLs and template expressions. It does not infer dynamically generated classes.
2. From the site root, create and review the manifest in a private temporary directory outside the web root. It should contain only the format number and utility names. Limits are 4 MiB of input HTML, 1,024 distinct names and 96 bytes per name.

```sh
umask 077
work=$(mktemp -d)
php scripts/tailwind-remote.php extract < extra-classes.html > "$work/classes.json"
cat "$work/classes.json"
```

3. After review, run the compiler. Stop if any command fails. The SSH client must know the host key in advance.

```sh
ssh -T -o BatchMode=yes -o StrictHostKeyChecking=yes una-css < "$work/classes.json" > "$work/bundle.json"
php scripts/tailwind-remote.php install < "$work/bundle.json"
```

4. Select the printed filename in **Studio → Settings → Interface → Active Tailwind build** and save. Check the affected pages and Studio. To roll back, choose the previous filename. Each build includes the stock rules, so use one combined manifest for all the custom utilities the site needs.

The installer validates the format, size and digest before publishing a complete file under `plugins_public/tailwind/css/`. It needs write access and hard-link support in the existing Tailwind directories. An identical build reuses its file. The digest detects transfer errors. SSH authenticates the builder. Installing a file leaves the active setting unchanged.

Store the reviewed manifest with the site's deployment configuration. Rebuild after changing UNA revisions, changing the custom classes or replacing generated public assets. Restore the stock selection before removing an active custom file.
