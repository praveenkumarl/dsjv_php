# Technical Specification, Part 3A: Using the Existing Matching Module

**Amends:** Part 3 (`Tamil_Panchang_Spec_Part3_Birth_Chart_Muhurtham.md`)
**Purpose:** The owner already has a separate matching (porutham) module with additional rules. The personal muhurtham engine must **use that module** for marriage matching instead of the built-in Module P in Part 3. Part 3A defines the adapter, the normalized contract, how the module's verdict gates the muhurtham finder, and the tests.

Where Part 3A conflicts with Part 3, **Part 3A wins**.

---

## 0. Instructions to the Agent

1. **Do not modify the existing matching module** unless the owner explicitly approves. Wrap it with an adapter.
2. **Do not reimplement or "correct" its rules.** Its rules are owner-managed. The engine reports what the module says.
3. **Do not seed the Part 3 section 5 tables** (Gana, Yoni, Rasi, Vasya, Rajju, Vedhai, friendship) unless `matching.builtin_enabled = true` (section 7, optional cross-check mode).
4. Start with the **discovery step** (section 1) and write its findings to `docs/matching_module_contract.md` before writing the adapter.
5. All results from the module carry `reference_status = external` and the module's name and version (section 2.4).

---

## 1. Discovery Step (agent must complete first)

Locate the matching module in the repository (search for porutham, matching, kundali match, dasa koota, dina/rajju/vedha, Gana, Yoni terms) and record in `docs/matching_module_contract.md`:

| Item | What to record |
|---|---|
| Entry points | Class and method names, or REST endpoint, or CLI command, with file paths |
| Invocation style | PHP class/function call, HTTP service, or CLI/process; sync or async; timeout behaviour |
| Inputs | Exactly what it needs: birth data (date, time, place), Moon nakshatra/rasi, full chart JSON, gender flags, or a mix |
| Index conventions | Nakshatra indexing (0 or 1 based, names, Tamil/Sanskrit/English spellings), rasi indexing, gender codes, which person is "girl" and "boy" |
| Ayanamsa and node settings | What it assumes; mismatch with the Part 1 engine (Lahiri, mean node) must be recorded |
| Outputs | Result structure per rule, numeric scores and maxima, an overall verdict or score, how mandatory or "essential" factors are marked |
| Rule list | Every rule the module evaluates, including the additional rules beyond the ten standard poruthams, and for each: what it compares |
| Date dependence | Whether any rule depends on the wedding date or time (for example dasha, Guru Bala, transit checks). Set `capabilities.date_dependent_rules` accordingly |
| Dosha support | Whether it evaluates Kuja dosha, Dasa sandhi, Papa samyam, Rahu-Ketu or other doshas for a person or a pair |
| Configuration | Region/tradition switches, thresholds, options |
| Existing tests | Fixtures and expected outputs that can be reused as golden tests |
| Versioning | How to obtain a module version or rules hash for cache keys |

If any item cannot be determined from the code, list it under "Open questions" in the same document and ask the owner (section 9). Do not guess.

---

## 2. Adapter Design

### 2.1 Interface

Namespace suggestion: `App\Personal\Matching`.

```php
interface MatchingProvider {
    public function capabilities(): MatchingCapabilities;
    public function version(): string;                       // module version or rules hash
    public function matchPair(PersonProfile $girl, PersonProfile $boy, MatchOptions $o): MatchingResult;
    // Only if capabilities()->dateDependentRules is true:
    public function evaluateForDate(PersonProfile $girl, PersonProfile $boy, \DateTimeImmutable $eventLocal, MatchOptions $o): MatchingResult;
    // Optional; return null when the module does not support the check:
    public function personDoshas(PersonProfile $p, MatchOptions $o): ?PersonDoshaResult;
    public function pairDoshaComparison(PersonProfile $a, PersonProfile $b, MatchOptions $o): ?PairDoshaResult;
}

final class MatchingCapabilities {
    public bool $porutham;               // pair matching available
    public bool $dateDependentRules;
    public bool $kujaDosha;
    public bool $dasaSandhi;
    public bool $papaSamyam;
    public array $extraRuleCodes;        // codes of rules beyond the standard ten
}
```

Implementations:
- `ExistingModuleMatchingProvider` (default): wraps the owner's module via a mapper (2.2).
- `BuiltinMatchingProvider` (optional, section 7): the Part 3 section 5 logic, used only as a cross-check oracle.

Selection by config `matching.provider = external | builtin | compare`. Default `external`.

### 2.2 Mapper (inputs)

`PersonProfile` (normalized, produced by Part 3 module N) holds: `person_id`, `gender`, `moon_nakshatra` (1..27), `moon_pada` (1..4), `moon_rasi` (1..12), `lagna_rasi`, planet positions (longitude, rasi, house), navamsa rasis, `birth_utc` and `time_accuracy` (only if the module needs them), and `sensitivity_flags`.

`ModuleInputMapper` converts a `PersonProfile` into the module's native input using a config file `config/matching_adapter.php`:

```php
return [
  'star_index_base'   => 1,                  // module's nakshatra index base (0 or 1)
  'rasi_index_base'   => 1,
  'star_name_map'     => [...],              // idx -> module's spelling (only if names are required)
  'gender_values'     => ['female' => 'F', 'male' => 'M'],
  'girl_boy_order'    => 'girl_first',       // argument order expected by the module
  'pass_birth_data'   => false,              // true only if the module insists on raw birth data
  'timeout_ms'        => 5000,
];
```

Rules for the mapper:
- Pass only the fields the module needs. Do not pass names or birth place unless the module requires them, and never log them (Part 3 section 9).
- If the module takes raw birth data and computes its own Moon position, add a **consistency check**: compare the module's Moon nakshatra and rasi with the engine's natal chart and raise a `matching_input_mismatch` warning when they differ (ayanamsa or node differences, timezone handling).
- Validate mapped values (nakshatra 1..27, rasi 1..12, pada 1..4) and fail fast with a clear error.

### 2.3 Normalized output

The adapter converts the module's native output into this structure (`MatchingResult`):

```json
{
  "provider": {"name": "existing-matching-module", "version": "<module version or rules hash>"},
  "direction": "girl_to_boy",
  "items": [
    {
      "code": "RAJJU",
      "name_en": "Rajju", "name_ta": "ரஜ்ஜு",
      "result": "uthamam|madhyamam|no|n_a",
      "score": 1, "max_score": 1,
      "blocking": true,
      "extra": false,
      "explanation": "short neutral text",
      "native": { }
    }
  ],
  "verdict": {
    "status": "acceptable|weak|not_recommended_by_rules|n_a",
    "basis": "module_verdict|score_threshold|blocking_items",
    "total_score": 6.5, "max_score": 10,
    "blocking_failures": ["VEDHAI"]
  },
  "doshas": [],
  "warnings": [],
  "reference_status": "external"
}
```

Field rules:
- `items[]` contains **every rule the module evaluated**, including the owner's additional rules (`extra = true`). Keep the module's code names where they exist; otherwise create stable codes.
- `native` keeps the module's raw output for that item so nothing is lost (visible to the owner in debug views, hidden in public outputs).
- `blocking` is true when the module marks the factor as essential or mandatory. If the module has no such flag, use `config('matching.blocking_item_codes')` (defaults to empty; the owner fills it in). Do not default to Rajju and Vedhai here, since the owner's module defines its own policy.
- `verdict.status` comes from the module's own verdict when it has one (`basis = module_verdict`). If it only returns a score, use `matching.verdict_thresholds` from config (`basis = score_threshold`). If it returns neither, status = `n_a`.
- Normalize `result` as follows: native pass or full score = `uthamam`; partial or conditional = `madhyamam`; fail = `no`; not evaluated = `n_a`. Provide the mapping in `config/matching_adapter.php` under `result_map`.

### 2.4 Provenance and reference status

Add `external` to the `reference_status` enum:

```sql
-- applies to every table/column using the reference_status enum added in Part 2 section 1.4
ALTER TABLE ... MODIFY reference_status ENUM('verified','corroborated','unverified','needs_calibration','external') NOT NULL;
```

Matching results are shown as "Matching module rules (owner-managed), version X". The engine neither claims nor implies verification of them. Output footnotes use the module name and version.

### 2.5 Dosha checks

Per capability (`matching.dosha_source.<check> = external | builtin | none`, defaults below):

| Check | Default | Condition |
|---|---|---|
| Kuja dosha (person and pair) | `external` if `capabilities.kujaDosha`, else `builtin` (Part 3 module K) | |
| Dasa sandhi | `external` if `capabilities.dasaSandhi`, else `builtin` | |
| Papa samyam | `external` if `capabilities.papaSamyam`, else `none` | Built-in is `needs_calibration` and not seeded |

If both are enabled (`compare` mode), the external result is authoritative and differences are logged (section 7). Never mix sub-results of two sources inside one pair header without labelling each by source.

### 2.6 Caching and invalidation

Cache key: `(girl_chart_hash, boy_chart_hash, provider.name, provider.version, options_hash, event_date?)`. The module version or rules hash changes invalidate the cache automatically. If the module cannot supply a version, hash the module's rule/config files and record the hash. Cache TTL is not needed beyond invalidation.

### 2.7 Errors and timeouts

| Situation | Behaviour |
|---|---|
| Module exception, timeout, or malformed output | `MatchingResult.verdict.status = n_a`, warning `matching_unavailable` with a non-sensitive reason; no partial data |
| Input mismatch warning (2.2) | Result is returned with the warning attached |
| Missing person data (for example `moon_ambiguous`) | Do not call the module; return `n_a` with the reason |

The finder's behaviour on `n_a` is set by `matching.missing_policy`: `block` (default for MARRIAGE: no dates ranked) or `warn_and_continue` (dates ranked, header shows "Matching not evaluated").

---

## 3. Changes to Part 3

### 3.1 Superseded and amended sections

| Part 3 section | Change |
|---|---|
| 0.4 status register | Porutham-related rows (porutham counting rules, Rajju, Vedhai, Gana/Yoni/friendship, Rasi, Vasya) are **superseded**: those rules are owned by the matching module, status `external`. Kuja rows apply only when the built-in dosha source is used. |
| 1 Scope | Module P is replaced by "Matching adapter" (this document). |
| 2 Configuration | Remove `porutham_min_count` and `porutham_mandatory` (the module defines policy). Add `matching.*` keys from section 5 below. |
| 5 (Module P, all subsections) | **Not implemented** in `external` mode. Retained only as the optional `BuiltinMatchingProvider` (section 7). |
| 6 (Dosha engine) | Used only for checks whose `dosha_source` resolves to `builtin` (2.5). |
| 8.3 event matrix, MARRIAGE row | "Porutham verdict (5.12)" becomes "Matching provider verdict (`MatchingResult.verdict`)". |
| 8.5 step 0 | Replaced by 3.2 below. |
| 8.6 output header | `pair.porutham` becomes `pair.matching` with the normalized structure of 2.3. |
| 8.7 tests M-1 | Replaced by A-4 and A-5 below. |
| 10 owner actions 2 and 4 | Replaced by section 9 below. |

### 3.2 Replacement for 8.5 step 0 (pair-level gate)

```
0. PAIR-LEVEL (MARRIAGE only):
   provider = MatchingProviderFactory::make()
   result = cache(provider.matchPair(bride, groom, opts))
   status = result.verdict.status
   if status == 'n_a':
        policy = config matching.missing_policy
        if policy == 'block' and not opts.override_matching: return {status:'matching_unavailable', result}
        else continue with header warning
   if status == 'not_recommended_by_rules' and not opts.override_matching:
        return {status:'pair_blocked_by_rules', matching: result}      # no dates ranked
   attach result to the response header
   if provider.capabilities().dateDependentRules:
        for each candidate DAY: dayMatch = provider.evaluateForDate(bride, groom, day, opts)
              - if dayMatch.verdict.status == 'not_recommended_by_rules': day rejected, reason 'MATCHING_DATE_RULE:<codes>'
              - else carry dayMatch.items flagged date-dependent into the day's reasons and warnings
```

Notes:
- The gate uses **only** the module's verdict. The engine does not decide which poruthams are mandatory.
- Matching is a pair-level result and does not change ranking between dates, except through date-dependent items from `evaluateForDate`. Therefore the pair score is not added to date scores by default; the optional config `matching.score_weight_per_point` (default 0) allows adding `weight x total_score` to the date score of date-dependent results only.
- With `override_matching = true`, dates are ranked as tier C and the response states "Matching verdict overridden by the user".

### 3.3 Dependency summary

The other personal modules (N, D, G, L, M-finder, privacy) are unchanged. Natal chart output (module N) is the only upstream dependency of the adapter.

---

## 4. Data and Schema

```sql
CREATE TABLE matching_results_cache (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  cache_key CHAR(64) NOT NULL UNIQUE,         -- hash of key parts in 2.6
  girl_person_id BIGINT NOT NULL,
  boy_person_id BIGINT NOT NULL,
  provider_name VARCHAR(80) NOT NULL,
  provider_version VARCHAR(80) NOT NULL,
  event_date DATE NULL,
  result_json JSON NOT NULL,                  -- normalized MatchingResult (no direct identifiers)
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (girl_person_id) REFERENCES persons(id) ON DELETE CASCADE,
  FOREIGN KEY (boy_person_id)  REFERENCES persons(id) ON DELETE CASCADE
);
```

Deleting a person deletes related cached matching results (cascade). The cache stores no names or birth places.

---

## 5. Configuration (`matching.*`)

| Key | Default | Notes |
|---|---|---|
| `matching.provider` | `external` | `external`, `builtin`, `compare` |
| `matching.builtin_enabled` | false | Seeds the Part 3 section 5 tables for `compare` mode |
| `matching.missing_policy` | `block` | `block` or `warn_and_continue` |
| `matching.blocking_item_codes` | [] | Used only if the module has no native essential-factor flag |
| `matching.verdict_thresholds` | null | Used only if the module returns a score but no verdict, for example `{"acceptable": 6, "weak": 4}` |
| `matching.result_map` | module-specific | Native to normalized results (2.3) |
| `matching.dosha_source.kuja` / `.dasa_sandhi` / `.papa_samyam` | see 2.5 | |
| `matching.score_weight_per_point` | 0 | Only affects date-dependent results |

---

## 6. API and Output Changes

- `POST /api/v1/porutham` now calls the provider and returns the normalized `MatchingResult`. Request body unchanged (`girl_person_id`, `boy_person_id`, `options`); add `event_date` (optional) for date-dependent modules.
- `POST /api/v1/muhurtham/personal` returns `pair.matching` per section 3.1 and accepts `override_matching`.
- Exports (HTML, PDF, CSV, JSON, ICS): show every `items[]` entry including the owner's extra rules, with the provider name and version in a footnote. The Part 3 notice text stays on every output.

---

## 7. Optional Cross-Check Mode (`matching.provider = compare`)

Purpose: help the owner see where the existing module and the Part 3 built-in tables disagree, to review either side. The external result is always authoritative.

- Requires `matching.builtin_enabled = true` (seed Part 3 section 5 tables).
- For each pair evaluated, run both providers and store `matching_diff` entries (`item_code`, `external_result`, `builtin_result`) in `tests/reports/matching_diff_<date>.csv`.
- A command `bin/panchang matching:compare --pairs=pairs.csv` runs 50 or more sampled pairs and writes the report. No user-facing output changes in this mode apart from a hidden `diff` field for the owner.

---

## 8. Tests

| ID | Test |
|---|---|
| A-1 | **Mapper:** index and spelling conversion for all 27 nakshatras and 12 rasis round-trips correctly for the module's conventions; invalid values fail fast. |
| A-2 | **Normalization:** feed recorded native outputs (fixtures taken from the module's own tests) and confirm `items[]`, `result`, `blocking`, `extra` and `verdict` match the expected normalized structure. Every rule the module evaluates appears as an item. |
| A-3 | **Golden pairs:** at least 20 pairs with expected module outputs supplied by the owner; adapter output matches exactly, including the owner's extra rules. |
| A-4 | **Gate:** when the module's verdict is `not_recommended_by_rules`, the personal finder returns `pair_blocked_by_rules` and no dates; with `override_matching` it returns tier C dates and the override statement. |
| A-5 | **Missing policy:** simulated timeout and malformed output produce `matching_unavailable`; policy `block` stops ranking, `warn_and_continue` ranks dates with the header warning. |
| A-6 | **Input consistency:** if the module recomputes the Moon from raw birth data, a deliberate ayanamsa or timezone mismatch raises `matching_input_mismatch`. |
| A-7 | **Date-dependent rules:** if capabilities say so, `evaluateForDate` is called per candidate day, a failing day is rejected with `MATCHING_DATE_RULE:<codes>`, and results are cached per event date. If not, `matchPair` is called once per pair. |
| A-8 | **Cache:** changing the module version or rules hash invalidates the cache; deleting a person removes cached results. |
| A-9 | **Provenance:** every `MatchingResult` has `reference_status = external`, the provider name and the version; outputs show the footnote. |
| A-10 | **Privacy:** adapter logs contain no names, birth places, or raw birth data; only `person_id`s and codes. |
| A-11 | **Compare mode (if enabled):** the diff report is generated and the external result remains the one used for gating. |

---

## 9. Owner Actions

1. Confirm the module's location in the repository and approve read-only wrapping (no changes to the module).
2. Answer the "Open questions" the agent records in `docs/matching_module_contract.md` after discovery. The most likely ones: what the module takes as input, which person is "girl" and "boy" in its arguments, how it marks essential factors, and whether any of its rules depend on the wedding date.
3. Provide at least 20 golden pairs with the module's expected outputs (A-3).
4. Decide `matching.missing_policy` (block or continue) and whether the optional compare mode is wanted.
5. Confirm which dosha checks the module already covers so the built-in Part 3 module K is used only for the rest.

---

## 10. Delivery Order

1. Discovery step and `docs/matching_module_contract.md` (section 1).
2. Interfaces, config and `reference_status` enum change (sections 2.1, 2.4, 5).
3. Mapper and normalization with unit tests A-1 and A-2.
4. Provider implementation, error handling and caching (2.6, 2.7, A-5, A-8).
5. Dosha source selection (2.5).
6. Finder integration (3.2), API changes (6) and tests A-3, A-4, A-6, A-7, A-9, A-10.
7. Optional compare mode (7, A-11).
8. Update `docs/reference_status.md` to list matching rules as owner-managed (`external`).

### Definition of Done

- The personal finder gates marriage dates exclusively on the owner's module verdict, with no built-in porutham logic active in `external` mode.
- All items the module evaluates, including the additional rules, are visible in the outputs with the module name and version.
- All tests above pass; no personal data in logs.
