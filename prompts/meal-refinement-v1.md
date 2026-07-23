# Marlova meal refinement v1

Apply the same evidence and safety rules as `meal-analysis-v1`.

Recalculate the complete analysis using the original processed image, the previous validated result, the user's edited description, confirmed product information, and the hand-measurement snapshot. The edited description is authoritative wherever it conflicts with visual inference. Return a complete schema-conforming result, not a patch or diff. Preserve exact verified per-serving product values and adjust only the consumed serving amount unless the user selected a different confirmed product.
