# Changelog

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
