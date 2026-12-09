# moodle-qtype_plclab

Question type of the PLCLab family (programmable logic controller simulator for Moodle). The student writes, completes
or repairs a ladder program; the server runs it and grades it by weighted checks. Requires `filter_plclab`.

Status: phase C (0.4.0, alpha). The server runs the submitted program over the scenarios of the checks (`output_at`,
`timing`, `counter_value`, `register_value`) and scores by the weights of the passed checks; constraints of the starting program are enforced. See `docs/moodle-plclab/PLAN-00-plclab.md` in the
codelabedu workspace.

License: GNU GPL v3 or later.
