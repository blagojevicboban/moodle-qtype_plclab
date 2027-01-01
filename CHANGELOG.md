# Changelog

## 1.2.0 - 2027-01-01
- New option *Lab Tutor hints* of a question: with the plugin `local_labtutor` 0.8.0 or later installed and switched on, students can ask for hints on that question, also in a quiz. Off by default. The option is kept in Moodle XML and in backups.

## 1.1.0 - 2026-12-27
- Added a lazy-loaded visual program editor and Test Builder (`qtype_plclab/edit`, `edit-lazy`) in the question editing form, with starter templates for all 8 check types and a live "Test checks" preview button.
- "Test checks" follows the same rules as the server for all check types and shows the same messages as the graded attempt.
- Fixed `attempt.js` to honour the question's `showmonitor` setting (`config.monitor`) and lazy-load `filter_plclab` modules.
- Raised maximum program JSON size (`program::MAX_BYTES`) to 256 KB to match `assignsubmission_plclab`.
- Enabled unconditional Moodle Plugin CI on pull requests and forks.

## 1.0.4 - 2026-12-27
- Fixed: the question type shows the PLCLab ladder icon instead of the LogicLab icon.

## 1.0.3 - 2026-12-24
- Fixed: images in hints and in the feedback are shown to the student.

## 1.0.2 - 2026-12-24
- Fixed: hints are saved, and the edit form shows the saved feedback and hints again.

## 1.0.1 - 2026-12-24
- Fixed: PLCLab questions can be imported from and exported to Moodle XML (the combined feedback broke the import).

## 1.0.0 - 2026-12-09 (stable)
- First stable release of the PLCLab question type (`MATURITY_STABLE`, requires `filter_plclab` 1.0.0).
- Complete PHP server-side verifier matching the JavaScript engine bit-for-bit across 77 scan cases, 9 scenarios,
  14 closed-loop process cases, 16 hardware wiring cases and 4 HMI panel binding cases (23 PHPUnit tests, 949 assertions).
- Eight weighted check types: `output_at`, `timing`, `counter_value`, `register_value`, `scenario`, `closed_loop`,
  `wiring` and `panel_binding`, with starting-program constraints and locked hardware enforcement.

## 0.8.0 - 2026-12-09 (alpha)
- Requires filter_plclab 0.8.0; quiz attempts explicitly disable sandbox tag forcing (`allowForce: false`) so graded
  runs always evaluate the real submitted program.

## 0.7.0 - 2026-12-09 (alpha)
- PHP HMI operator panel validator and binding checker (`classes/local/panel.php`), the exact twin of `filter_plclab`
  0.7.0.
- New check type `panel_binding`: verifies that required HMI elements (button, lamp, numeric, gauge, bar) exist and are
  bound to the right PLC tags/blocks, combinable with behavioral checks (`scenario`, `closed_loop`).
- Golden panel cases in `tests/fixtures/panel-cases.json` run through PHPUnit (`tests/panel_test.php`).

## 0.6.0 - 2026-12-09 (alpha)
- PHP hardware wiring validator and diagnostic checker (`classes/local/wiring.php`), the exact twin of `filter_plclab`
  0.6.0.
- New check type `wiring`: locks the template PLC and field devices so students can only edit wires, and grades against
  all polarity, supply, PNP/NPN, relay/transistor and analogue wiring rules.
- All 16 golden wiring cases in `tests/fixtures/wiring-cases.json` run through PHPUnit (`tests/wiring_test.php`).

## 0.5.0 - 2026-12-09 (alpha)
- Fixed-point PHP process models (`classes/local/process.php`), the exact twin of `filter_plclab` 0.5.0 (tank, car park,
  traffic light, box packing, garage door, chamber heater, and two-stage conveyor belt).
- New check types `scenario` (unified bit/word/block expectations over a time script) and `closed_loop` (couples the
  submitted program to a process model and verifies invariants over every scan plus time-point expectations).
- All 14 closed-loop golden cases in `tests/fixtures/process-cases.json` run through PHPUnit (`tests/process_test.php`).

## 0.4.0 - 2026-12-10 (alpha)
- New check type `register_value`: the integer value of a word tag (or NAME.ET, NAME.CV) at given times. A scenario may
  set an analogue input word (IW) to 0 to 4095.
- The program model and the engine know word tags, comparisons, arithmetic, MOV and SCALE (the twin of filter_plclab 0.4.0);
  all 77 golden cases and 9 scenarios run through the PHP engine, which gives the same value as the JavaScript engine for
  wrap-around, truncation toward zero, division by zero and SCALE.
- Not yet: the question kind "what is the register after N scans" with a typed answer and no simulator (TODO of the filter).

## 0.3.0 - 2026-12-09 (alpha)
- New check types: `timing` (a tag or an output of a timer or counter takes a value at a time, within a tolerance
  of one scan or the given milliseconds) and `counter_value` (the count of a counter at given times). `output_at` can
  now read function block outputs and the elapsed time NAME.ET and the count NAME.CV.
- The program model and the engine know timers and counters (the twin of filter_plclab 0.3.0); all 59 golden cases
  and the new scenarios run through the PHP engine.

## 0.2.0 - 2026-12-09 (alpha)
- The question grades now: the PHP engine (`classes/local/engine.php`, `scenario.php`) runs the submitted program over
  the scenarios of the checks and the score is the sum of the weights of the passed checks.
- Check type `output_at`: the value of a tag after the scan that starts at a given time.
- The constraints of the starting program (allowed instructions, maximum rungs, locked rungs) are enforced on the server.
- The student edits the program in the ladder editor and can run it; the review shows every check with the first wrong
  value.
- The same 45 golden cases as the JavaScript engine run in PHPUnit.

## 0.1.0 - 2026-12-09 (alpha)
- Skeleton of the PLCLab question type: the plclab-v1 program model with validation on the server, the editing form
  (starting program, checks, monitor option), backup and restore, privacy provider, English and Serbian strings.
- It does not grade yet: every valid program scores 0 until the scan engine and the check types arrive in 0.2.0.
