# Analytics data dictionary

No event contains a meal image, full description, email, raw prompt, exact body measurement, cookie, or credential. `user_id` and `analysis_id` are pseudonymous public identifiers.

| Event | Properties | Default retention |
|---|---|---|
| `onboarding_started` | app_version, source | 13 months |
| `onboarding_completed` | duration_ms, hand_setup_status, macros_enabled | 13 months |
| `meal_draft_created` | entry_point, preselected_category | 13 months |
| `photo_processed` | original_size, processed_size, dimensions, mime | 30 days |
| `analysis_started` | source_type, model, prompt_version | 13 months |
| `analysis_completed` | latency_ms, confidence, token_counts, search_used | 13 months |
| `analysis_failed` | failure_code, retryable, attempt_count | 13 months |
| `description_edited` | character_delta, component_count_delta | 13 months |
| `estimate_refined` | version, calorie_delta, macro_deltas | 13 months |
| `meal_saved` | edits_count, refinements_count, duration_ms | 13 months |
| `product_match_confirmed` | rank, confidence, source_type | 13 months |
| `activity_added` | calories_bucket, affects_target | 13 months |
| `meal_deleted` | age_days_bucket, image_deleted | 13 months |
| `account_deleted` | account_age_days_bucket | 30 days |

Provider and retention choices remain an open product decision. Update this table and the public privacy notice together.
