# Pixelforge Take-Home Assessment Prompt

## Objective
Build a web application using **Laravel, Vue, and Inertia** that integrates with the **Pixelforge AI** image-generation API. The app must allow users to generate images, track costs with a markup, manage generation history with live updates, and robustly handle webhooks.

## Core Requirements

### 1. Image Generation UI
- **Page:** A generation interface where users enter a prompt and select size, quality, and optional reference image URLs.
- **Cost Estimation:** Display the estimated cost to the user *before* they submit the request.
- **Backend:** Forward requests to the Pixelforge API.

### 2. Pricing & Credits
- **Currency:** Use US Dollars (credits = USD).
- **Markup:** User Price = Pixelforge Cost + 25%.
- **Handling Fractions:** Pixelforge costs are in fractions of a cent; handle these precisely.
- **Actual Cost:** Record the exact actual cost once the generation finishes (asreported by Pixelforge).
- **Failures:** Generations that fail must cost the user $0.

### 3. Generation History
- **View:** A list of user generations showing:
    - Live status: `queued`, `processing`, `succeeded`, or `failed`.
    - Estimated cost vs. Actual cost.
    - The generated image (if successful).
- **Updates:** Ensure the UI reflects status changes (consider polling or WebSockets if appropriate, though the brief mentions polling as an alternative to webhooks).

### 4. Webhook Integration
- **Endpoint:** Create a secure endpoint to receive Pixelforge webhooks.
- **Verification:** Verify webhook signatures as per API documentation.
- **Robustness:** 
    - Handle events delivered multiple times (idempotency).
    - Handle events delivered out of order.
    - Ensure the database reaches the correct final state regardless of delivery sequence.

### 5. Deployment
- The app should be ready for deployment (e.g., Laravel Cloud).

## Stretch Goals (Bonus)
### Admin Report
- A dashboard for operators showing:
    - **Credit Spend:** Total charged to users.
    - **Provider Costs:** Total charged by Pixelforge.
    - **Profit:** Difference between spend and cost.
    - Breakdowns by day and by user.
    - Ensure provider costs align with `GET /v1/usage`.

### Balance Management
- Track user credit balances.
- "Buy Credits" button (simulated purchase).
- Prevent generations if the user's balance is insufficient for the estimate.

## Technical Standards
- **Correctness over Polish:** Accurate financial recording is the #1 priority.
- **Robustness:** Handle API rate limits, concurrency limits, and overloads.
- **UX:** Clear cost communication and status feedback.
- **Code Quality:** Readable, maintainable, and idiomatic Laravel/Vue code.

## Implementation Strategy
1. **Research:** Read Pixelforge API documentation (need to find/access these docs).
2. **Setup:** Configure Laravel with Jetstream/Inertia (or similar) and Fortify for auth.
3. **Database:** Design schema for `generations`, `transactions`/`ledger`, and `webhooks`.
4. **API Client:** Build a robust client for Pixelforge with error handling.
5. **Webhook Handler:** Implement signed webhook verification and idempotent processing.
6. **Frontend:** Build the Vue components for generation and history.
7. **Validation:** Use Pixelforge test keywords (`[fail]`, `[slow]`, `[duplicate]`) to verify robustness.

---
**Instruction for Gemini CLI:**
"Execute the implementation of the Pixelforge assessment as described above. Start by researching the API documentation and setting up the core database schema for generations and cost tracking."
