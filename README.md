# Sign files

✔ Sign pdf files via DocuSign.

This app is seamlessly integrated into the files list (Files app).

Files can optionally be signed with DocuSign.

## Settings

In the DocuSign admin settings section, you can add your DocuSign credentials (Integration Key & Secret Key).
Once successfully connected to the DocuSign API Service, the 'Sign Document' option will become available in the dropdown menu for files.

## Audit log

With the Auditing / Logging app (`admin_audit`) enabled, these actions are written to the audit log. On Nextcloud 36 and later each entry also carries its operation id.

| Operation | Logged when |
| --- | --- |
| `integration_docusign.account.connected` | An admin connects the DocuSign account via OAuth (the DocuSign account email is logged, never a token) |
| `integration_docusign.account.disconnected` | An admin disconnects the DocuSign account |
| `integration_docusign.admin_config.updated` | An admin changes DocuSign settings (only the setting names are logged) |
| `integration_docusign.file.sent_for_signature` | A file is sent to DocuSign for signature (file id, number of recipients, recipient user ids) |

## Build

Just run:
```
make dev
```
or for production:
```
make build
```

## Screenshots

![1](https://github.com/nc-fkl/integration_docusign/blob/main/img/screenshot_docusign_1.png?raw=true)
![2](https://github.com/nc-fkl/integration_docusign/blob/main/img/screenshot_docusign_2.png?raw=true)
![3](https://github.com/nc-fkl/integration_docusign/blob/main/img/screenshot_docusign_3.png?raw=true)
