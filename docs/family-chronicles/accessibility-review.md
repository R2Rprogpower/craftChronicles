# Family Chronicles accessibility review

Reviewed: 2026-11-30

## Verified contracts

The authenticated desktop and mobile Playwright flows verify:

- one main landmark and one level-one page heading;
- a first-focus skip link that moves focus to the Family Chronicles main area;
- native labelled controls for the answer, filters, profile and research forms;
- named question-mode toggle buttons with an exposed pressed state;
- a named progress bar with a numeric current value;
- a labelled profile switcher made from native buttons;
- focused live regions for answer, save, recording and upload status;
- WCAG 2.0/2.1 A and AA axe rules with no serious or critical violations.

The review removed an incomplete ARIA tab pattern from the profile switcher.
Profiles are now native pressed buttons in a named group, so their keyboard
behaviour is predictable without requiring custom arrow-key handling. It also
replaced a live region around the entire question card with focused atomic live
regions. This prevents a screen reader from repeating the answer editor and
attachment controls whenever only the question or save state changes.

## Human speech-output pass

Automated accessibility trees and axe cannot prove that spoken output is clear.
Complete this short pass on real hardware before calling the human review done:

1. Windows: start NVDA; macOS/iOS: start VoiceOver; Android: start TalkBack.
2. Sign in, open `/family-chronicles`, press `Tab`, and activate the skip link.
   Confirm focus lands on “Семейная летопись”.
3. Navigate by headings and landmarks. Confirm there is one main area and the
   question, attachments and research sections are understandable out of context.
4. Switch a person and a question mode. Confirm the selected button state and
   the new question are announced once, not as a repeated reading of the page.
5. Type into “Ваш рассказ”, wait for autosave, and confirm the save status is
   announced without moving focus.
6. Select a small file and confirm upload progress/completion is announced.
7. Start and stop an audio recording after granting permission. Confirm the
   recording state is announced and focus remains on the controls.
8. Trigger one validation error and confirm the error is spoken and can be
   reached without a mouse.

Record the device, browser, screen reader/version and any unexpected spoken
text. This pass is intentionally not marked complete by automation: it requires
a person to listen to the output.
