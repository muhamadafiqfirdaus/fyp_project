# Codex Task: Generate Chapter 6 Testing and Evaluation for My Actual Project

## Important Context

The PDF/sample chapter provided earlier is **only a reference for format and structure**.  
Do **not** copy its project examples, test data, modules, table contents, or wording.

Your task is to analyze **my actual project code** and create Chapter 6 based only on the real features implemented in my project.

Use the reference only to understand the expected report sections:

1. 6.1 Unit Testing
2. 6.1.1 Test Plan
3. 6.1.2 Test Data
4. 6.1.3 Test Results
5. 6.2 Integration Testing
6. 6.3 System Testing
7. 6.4 Usability Testing
8. 6.5 Acceptance Testing
9. 6.6 Summary

---

# Main Goal

Inspect my project files and generate a complete **Chapter 6: Testing and Evaluation** section for my final report.

The output must be specific to my actual project.

Do not invent features that do not exist.

---

# Step 1: Inspect the Project

First, analyze the project structure and identify:

- Project name
- Technology stack
- Main folders/files
- Main user roles
- Main pages/routes
- Main modules/features
- Forms
- Database models/tables
- API endpoints, if any
- Admin functions
- User-facing functions
- Authentication system
- CRUD functions
- File upload/download features, if any
- Search/filter features, if any
- Shopping/cart/order features, if any
- Feedback/contact/report features, if any

After inspection, use the real project features to create testing content.

If a feature does not exist in the project, do not include it.

---

# Chapter 6 Output Format

Generate the final answer as a complete Markdown report section:

```markdown
# Chapter 6: Testing and Evaluation

## 6.1 Unit Testing

...
```

Use formal academic writing and neat tables.

---

# 6.1 Unit Testing

Write a short paragraph explaining that unit testing was conducted to test individual modules separately to verify their functionality and identify potential bugs.

Use only the actual modules found in the project.

---

## 6.1.1 Test Plan

Create a table using this format:

| Module | No. | Test ID | Function | Test Date |
|---|---:|---|---|---|

Requirements:

- Include 8 to 12 test cases if the project has enough features.
- Use realistic Test IDs such as T01, T02, T03.
- Use actual functions from the project.
- Use consistent test dates.
- Do not use examples from the reference PDF unless the project actually has the same feature.

---

## 6.1.2 Test Data

Create a table using this format:

| Module | Test Case | Function | Relevant Test Data |
|---|---|---|---|

Requirements:

- Match the test cases from 6.1.1.
- Include realistic test data based on the actual form fields, database fields, or UI inputs.
- Use only data that makes sense for the real project.

Examples of possible data types, only if relevant:

- Name
- Email
- Password
- Username
- Category
- Product name
- Price
- Image
- File
- Comment
- Rating
- Search keyword
- Admin credentials

---

## 6.1.3 Test Results

Create a table using this format:

| Test Case | Test to Execute | Expected Result | Actual Result | Evaluation |
|---|---|---|---|---|

Requirements:

- Match the test cases from 6.1.1.
- Write clear test execution steps.
- Write expected results based on intended behavior.
- Write realistic actual results based on the implemented project.
- Evaluation should be **Pass**, **Fail**, or **Moderate Success**.
- If the project has visible bugs or missing validation, mention them honestly.
- Suggest fixes only when needed.

---

# 6.2 Integration Testing

Write a short paragraph explaining that integration testing was conducted to verify that different modules work together correctly.

Create a table using this format:

| No. | Test Case | Units Integrated | Test to Execute | Expected Result | Actual Result |
|---:|---|---|---|---|---|

Requirements:

- Include at least 5 integration test cases if possible.
- Use realistic workflows from the actual project.
- Examples of workflows, only if relevant:
  - Login + dashboard
  - Registration + database
  - Catalogue + search/filter
  - Catalogue + cart
  - Admin CRUD + public display
  - Upload form + file listing
  - Feedback form + admin view
  - User profile update + profile display

---

# 6.3 System Testing

Write a short paragraph explaining that system testing compares the completed system with the project requirements.

Create a table using this format:

| No. | System Requirement | Actual Developed Function |
|---:|---|---|

Requirements:

- Use actual requirements if they exist in the project documentation.
- If project requirements are not available, infer them carefully from the implemented features.
- Include 6 to 10 requirements.
- Use this style:
  - “The system shall allow users to...”
  - “The system shall enable users to...”
  - “The system shall provide admin with...”

---

# 6.4 Usability Testing

Write a short paragraph explaining that usability testing was conducted to evaluate whether users could use the system easily.

Create a table using this format:

| Date/Time | Task | Subject | Time Taken | Observation | Status | Conclusion |
|---|---|---|---|---|---|---|

Requirements:

- Include 5 to 8 usability tasks.
- Use subjects such as User 1, User 2, User 3.
- Use realistic observations based on the actual interface.
- Status can be **Success** or **Moderate Success**.
- Include at least one moderate success only if it makes sense.
- Do not include tasks for features that do not exist.

---

# 6.5 Acceptance Testing

Write a short paragraph explaining that acceptance testing verifies whether the completed system meets the requirements and is acceptable for users, supervisor, client, or demonstration.

Create a table using this format:

| Item | Description |
|---|---|

Include these rows:

- Tester
- Test Date
- Prototype Developer
- Test Objective
- Potential Test Inputs
- Expected Test Outputs
- Test Procedures
- Actual Test Results
- Comments by User

Requirements:

- Use my name as the prototype developer: **Afiq Firdaus**
- Make the objective specific to the actual project.
- Use realistic test procedures based on actual system features.
- Write the user comments in a formal academic style.

---

# 6.6 Summary

Write one formal paragraph summarizing:

- The testing activities conducted
- Whether the system worked correctly
- Whether the system met the requirements
- Any issues found
- Whether the system is ready for demonstration, deployment, or handover

---

# Screenshot Evidence Checklist

After Chapter 6, provide a screenshot checklist using this format:

| Figure No. | Screenshot Evidence | Related Test Case |
|---|---|---|

Requirements:

- Suggest screenshots that I should capture from my actual project.
- Do not suggest screenshots for features that do not exist.
- Use figure labels such as:
  - Figure 6.1
  - Figure 6.2
  - Figure 6.3

---

# Assumptions / Items to Confirm

At the end, include a short section called:

## Assumptions / Items to Confirm

List anything that cannot be confirmed from the code, such as:

- Exact testing date
- Tester name
- Whether supervisor/client tested the system
- Real user feedback
- Any missing project requirement document

---

# Important Rules

- The reference PDF is only for structure.
- Do not copy the reference project examples.
- Do not include IoT, cybersecurity, data science, or game development sections unless my actual project belongs to those categories.
- Do not invent modules.
- Be specific to my codebase.
- Use report-ready academic language.
- Keep tables clean and easy to paste into my report.
