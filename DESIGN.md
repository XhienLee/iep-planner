# Design notes

## Who and where

A class adviser in a public school, filling in an IEP on a laptop at home in the evening or on a phone between classes, often in a bright room. They are not SPED specialists and many of their learners are not yet assessed. The app should feel like a calm, well-made school form that does some of the thinking for them, never like a dashboard.

## Rules followed

- **Color:** tinted neutrals with one accent. Ground `#f3f5f4`, surface `#ffffff`, ink `#14201b`, accent green `#1c6b4a`. Red is kept for delete and errors, amber for "review due soon". The PDF uses the same accent and ink.
- **Type:** one family, Atkinson Hyperlegible Next, picked for readability for teachers and parents. A fixed rem scale (13, 14, 16, 18, 22, 28 px). Numbers that line up use tabular figures.
- **Space:** a 4 px based scale (4, 8, 12, 16, 24, 32, 48, 64).
- **Structure:** the learner page follows the six parts of the printed IEP in order, with a rail that marks which parts have content. No card grids, no decorative borders or gradients.
- **States:** every control has hover, focus, disabled and busy states; loading shows a skeleton; every empty list says what to do next; unsaved changes are flagged and guarded when leaving.
- **Writing help:** goal starters with `___` blanks put the cursor on the first blank and block saving until each one is filled.
- **Motion:** 150 to 250 ms ease-out, turned off for people who prefer reduced motion.
- **Chart:** one series per goal, a 2 px line with 9 px points, recessive grid, rating names on the axis, a tooltip on hover or focus, and the full list of checks as the table view.
