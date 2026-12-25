# moodle-qtype_plclab

**Website:** [PLCLab on CodeLab Edu](https://codelabedu.com/plc-ladder-moodle) · [playground](https://codelabedu.com/play-plclab) · [free question packs](https://codelabedu.com/packs)

Question type of the PLCLab family (programmable logic controller simulator for Moodle). The student writes, completes
or repairs a ladder program, wires PLC hardware terminals or binds HMI panel elements; the PHP server re-executes the
submission and computes the official grade. Requires `filter_plclab`.

**Release:** `1.0.0` (stable, Moodle 4.5 to 5.3).

## Check types

- `output_at`, `timing`, `counter_value`, `register_value`, `scenario`: open-loop time scripts over bit tags, word
  tags, timers (`NAME.ET`) and counters (`NAME.CV`).
- `closed_loop`: couples the submitted program to any of the 7 fixed-point process models (`tank`, `parking`, `traffic`,
  `packing`, `garage`, `heater`, `conveyor`) and verifies scan-by-scan invariants and time-point expectations.
- `wiring`: locks the template PLC and field devices and grades point-to-point hardware wiring rules (24 VDC / 230 VAC,
  PNP/NPN, relay/transistor, 0-10 V and 4-20 mA).
- `panel_binding`: verifies required HMI panel elements and tag bindings.

All golden cases in `tests/fixtures/` are shared with `filter_plclab` and verified by PHPUnit (`qtype_plclab_testsuite`).

License: GNU GPL v3 or later.

## Support the project

This plugin is free and open source, and every feature in it stays free. If it is useful in your teaching, you can support its development:

- [Sponsor on GitHub](https://github.com/sponsors/blagojevicboban)
- [Donate via PayPal](https://paypal.me/blagojevicboban)

A donation is voluntary. It does not unlock features or buy support. Bug reports and ideas are just as welcome in the issue tracker of this repository.
