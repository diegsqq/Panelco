# PANELCO III SmartDocs AI

## Response style

Use the `caveman` skill (`.claude/skills/caveman/SKILL.md`) for every chat reply in this project, from the first message of each session. Follow its rules, including its "When to break the rules" list: code, comments, commits, docs and PRs stay in normal prose. The user can switch it off with "stop caveman" or "normal mode".

## Coding approach

Use the `ponytail` skill (`.claude/skills/ponytail/SKILL.md`, level `full`) for every coding task in this project, from the first message of each session: the smallest complete change, reusing what the codebase already has. Never cut validation, error handling, security or accessibility. The user can switch it off with "stop ponytail" or "normal mode", or change level with `/ponytail lite|full|ultra`.
