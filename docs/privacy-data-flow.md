# Privacy data flow

```mermaid
flowchart LR
  U["Adult user in PWA"] -->|"profile, goals, activities"| A["Laravel API"]
  U -->|"processed image; EXIF removed"| A
  U -->|"temporary draft blob"| I["Browser IndexedDB\n24-hour maximum"]
  A -->|"structured records"| D["MySQL 8.4"]
  A -->|"private image object"| O["ConoHa Object Storage"]
  A -->|"image + relevant meal context only"| G["Paid Gemini API"]
  A -->|"pseudonymous events; no raw meal content"| M["Approved monitoring/analytics"]
  A -->|"commercial query when required"| S["Approved grounded search"]
```

## Rules

- Email, cookies, passwords, exact measurements, images, raw prompts, and full descriptions never enter general analytics.
- Image upload requires a verified adult account. Objects are private and addressed by server-generated random keys.
- The browser re-encodes selected images, which removes EXIF and location metadata before upload.
- MySQL stores a sanitized analysis input snapshot and image key/hash, not base64 image payloads.
- Gemini receives only fields relevant to the requested analysis. Production uses an appropriately billed project.
- Search is used only for commercial-product workflows and must follow current provider display, caching, linking, and retention terms.
- Users can delete an image while preserving nutrition, delete a meal, export structured data, or initiate account deletion.
- Active-system deletion is idempotent; backup retention is disclosed separately and never described as immediate erasure.

Final privacy copy, processor names, retention periods, support contact, and regional terms require product-owner/legal approval before beta.
