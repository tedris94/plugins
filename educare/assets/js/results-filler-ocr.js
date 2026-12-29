/**
 * Educare Results Filler — OCR helpers.
 *
 * Pure logic (text normalization, student matching, column mapping, Tesseract row parsing)
 * plus the browser-only pieces (image downscaling, Tesseract loader, sequential queue).
 * Exposed as window.EducareFillerOCR; also loadable from Node for tests.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.EducareFillerOCR = factory();
  }
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  var TESSERACT_URL = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';

  /* ------------------------------------------------------------------ text */

  var ARABIC_INDIC = '٠١٢٣٤٥٦٧٨٩';
  var PERSIAN_INDIC = '۰۱۲۳۴۵۶۷۸۹';

  function asciiDigits(text) {
    return String(text == null ? '' : text)
      .replace(/[٠-٩]/g, function (d) { return String(ARABIC_INDIC.indexOf(d)); })
      .replace(/[۰-۹]/g, function (d) { return String(PERSIAN_INDIC.indexOf(d)); })
      .replace(/[٫،]/g, '.');
  }

  /** Normalize a name / header for fuzzy comparison (Arabic + Latin). */
  function normalizeText(text) {
    var s = asciiDigits(text);
    try { s = s.normalize('NFD'); } catch (e) { /* old engines */ }
    s = s
      .replace(/[\u0300-\u036f]/g, '')            // latin accents
      .replace(/[\u064B-\u065F\u0670\u0640]/g, '') // arabic diacritics + tatweel
      .replace(/[أإآٱ]/g, 'ا')
      .replace(/[ىئی]/g, 'ي')
      .replace(/ؤ/g, 'و')
      .replace(/[ةۀہ]/g, 'ه')
      .replace(/ک/g, 'ك')
      .toLowerCase();
    try {
      s = s.replace(/[^\p{L}\p{N}]+/gu, ' ');
    } catch (e) {
      s = s.replace(/[^a-z0-9\u0600-\u06FF]+/g, ' ');
    }
    return s.replace(/\s+/g, ' ').trim();
  }

  function tokens(text) {
    var n = normalizeText(text);
    return n ? n.split(' ') : [];
  }

  function levenshtein(a, b) {
    if (a === b) return 0;
    if (!a.length) return b.length;
    if (!b.length) return a.length;
    var prev = [];
    var i, j;
    for (j = 0; j <= b.length; j++) prev[j] = j;
    for (i = 1; i <= a.length; i++) {
      var cur = [i];
      for (j = 1; j <= b.length; j++) {
        var cost = a.charAt(i - 1) === b.charAt(j - 1) ? 0 : 1;
        cur[j] = Math.min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + cost);
      }
      prev = cur;
    }
    return prev[b.length];
  }

  function tokenSimilarity(a, b) {
    if (!a || !b) return 0;
    if (a === b) return 1;
    var max = Math.max(a.length, b.length);
    var sim = 1 - levenshtein(a, b) / max;
    // Abbreviations: "maths" ~ "mathematics", "eng" ~ "english".
    var shorter = Math.min(a.length, b.length);
    var cp = 0;
    while (cp < shorter && a.charAt(cp) === b.charAt(cp)) cp++;
    if (cp >= 3 && cp / shorter >= 0.75) sim = Math.max(sim, 0.76);
    return sim;
  }

  /**
   * Similarity of two names/labels, 0..1. Tolerates word order, missing words
   * (first name only) and small spelling differences.
   */
  function similarity(a, b) {
    var ta = tokens(a);
    var tb = tokens(b);
    if (!ta.length || !tb.length) return 0;

    var used = {};
    var matched = 0;
    ta.forEach(function (x) {
      var best = 0;
      var bestIdx = -1;
      tb.forEach(function (y, idx) {
        if (used[idx]) return;
        var s = tokenSimilarity(x, y);
        if (s > best) { best = s; bestIdx = idx; }
      });
      if (best >= 0.75 && bestIdx >= 0) {
        used[bestIdx] = true;
        matched += best;
      }
    });

    var minLen = Math.min(ta.length, tb.length);
    var coverage = matched / minLen;
    var dice = (2 * matched) / (ta.length + tb.length);
    return Math.min(1, coverage * 0.7 + dice * 0.3);
  }

  /* -------------------------------------------------------------- matching */

  /**
   * Match OCR rows to template students.
   *
   * @param {Array} rows     [{number, name, values}]
   * @param {Array} students [{name, roll_no}]
   * @returns {Array} [{studentIndex (-1 if none), confidence: high|medium|low, score}]
   */
  function matchStudents(rows, students) {
    var positional = rows.length === students.length;
    return rows.map(function (row, ri) {
      var bestIdx = -1;
      var bestScore = 0;
      if (row.name) {
        students.forEach(function (stu, si) {
          var sc = similarity(row.name, stu.name);
          if (sc > bestScore) { bestScore = sc; bestIdx = si; }
        });
      }

      var numIdx = -1;
      if (row.number != null && !isNaN(row.number)) {
        var n = Number(row.number);
        numIdx = students.findIndex(function (stu) {
          var r = parseInt(stu.roll_no, 10);
          return !isNaN(r) && r === n;
        });
        if (numIdx < 0 && n >= 1 && n <= students.length) numIdx = n - 1;
      }

      if (bestIdx >= 0 && bestScore >= 0.8) {
        return { studentIndex: bestIdx, confidence: 'high', score: bestScore };
      }
      if (numIdx >= 0) {
        var nameAtNum = row.name ? similarity(row.name, students[numIdx].name) : 0;
        if (nameAtNum >= 0.4) return { studentIndex: numIdx, confidence: 'high', score: nameAtNum };
        if (bestIdx >= 0 && bestScore >= 0.55) {
          return { studentIndex: bestIdx, confidence: 'medium', score: bestScore };
        }
        return { studentIndex: numIdx, confidence: 'medium', score: nameAtNum };
      }
      if (bestIdx >= 0 && bestScore >= 0.55) {
        return { studentIndex: bestIdx, confidence: 'medium', score: bestScore };
      }
      if (positional) {
        return { studentIndex: ri, confidence: 'low', score: bestScore };
      }
      return { studentIndex: -1, confidence: 'low', score: bestScore };
    });
  }

  /* ----------------------------------------------------------- column map */

  /**
   * Fields a scanned column can fill in the current entry mode.
   *
   * @param {string} mode
   * @param {Array} subjects
   * @param {object} [limits] Optional Card Settings maxes {max_test,max_exam,ca_total_max,total_max}
   * @returns {Array} [{id, label, subjectKey, field: total|ca|exam|part, part, max}]
   */
  function buildTargets(mode, subjects, limits) {
    var lim = limits || {};
    var maxTest = Math.max(1, parseInt(lim.max_test, 10) || 20);
    var maxExam = Math.max(1, parseInt(lim.max_exam, 10) || 40);
    var caTotalMax = Math.max(1, parseInt(lim.ca_total_max, 10) || (maxTest * 3));
    var totalMax = Math.max(1, parseInt(lim.total_max, 10) || 100);
    var out = [];
    (subjects || []).forEach(function (sub) {
      var label = sub.label || sub.key;
      var subCaTotal = sub.ca_total_max != null ? Math.max(1, parseInt(sub.ca_total_max, 10) || caTotalMax) : caTotalMax;
      var subExam = sub.max_exam != null ? Math.max(1, parseInt(sub.max_exam, 10) || maxExam) : maxExam;
      if (mode === 'parts') {
        (sub.columns || []).forEach(function (col, ci) {
          var isExam = col.kind === 'exam';
          var colMax = col.max != null ? Math.max(1, parseInt(col.max, 10) || 1) : (isExam ? subExam : maxTest);
          out.push({
            id: sub.key + '|p|' + ci,
            label: label + ' — ' + (isExam ? 'Exam' : 'CA' + (ci + 1)) + ' (max ' + colMax + ')',
            subjectKey: sub.key,
            field: isExam ? 'exam' : 'part',
            part: ci,
            max: colMax
          });
        });
      } else if (mode === 'ca_total') {
        out.push({
          id: sub.key + '|ca',
          label: label + ' — CA total (max ' + subCaTotal + ')',
          subjectKey: sub.key,
          field: 'ca',
          part: 0,
          max: subCaTotal
        });
        out.push({
          id: sub.key + '|exam',
          label: label + ' — Exam (max ' + subExam + ')',
          subjectKey: sub.key,
          field: 'exam',
          part: 1,
          max: subExam
        });
      } else {
        out.push({
          id: sub.key + '|total',
          label: label + ' — Total (max ' + totalMax + ')',
          subjectKey: sub.key,
          field: 'total',
          part: 0,
          max: totalMax
        });
      }
    });
    return out;
  }

  var EXAM_RE = /exam|final|امتحان|الامتحان|نهايي|نهائي|فصلي/;
  var CA_RE = /اختبار|الاختبار|ca\b|continuous|مستمر|تقويم|test\b/;
  var FIELD_WORDS_RE = /\b(exam|final|test|ca|total|score|mark|marks)\s*[1-9]?\b|امتحان|الامتحان|نهايي|نهائي|اختبار|الاختبار|مستمر|تقويم|مجموع|درجه|الدرجه/g;

  /**
   * Detect whether a column header refers to Exam or CA/Test.
   * الاختبار = CA/test; الامتحان = exam. Bare subject names return unknown.
   */
  function detectField(header) {
    var n = normalizeText(header);
    var isExam = EXAM_RE.test(n);
    var isCa = CA_RE.test(n) && !isExam;
    var idxMatch = n.match(/(?:ca|test|اختبار|تقويم)\s*([1-9])/) || n.match(/\b([1-3])\b/);
    return {
      exam: isExam,
      ca: isCa,
      unknown: !isExam && !isCa,
      index: idxMatch ? parseInt(idxMatch[1], 10) : null
    };
  }

  function findSubject(header, subjects) {
    var h = normalizeText(header);
    if (!h) return null;
    var stripped = h.replace(FIELD_WORDS_RE, ' ').replace(/\b\d\b/g, ' ').replace(/\s+/g, ' ').trim();
    var best = null;
    var bestScore = 0;
    (subjects || []).forEach(function (sub) {
      var label = normalizeText(sub.label || sub.key);
      var key = normalizeText(sub.key);
      var score = 0;
      [label, key].forEach(function (cand) {
        if (!cand) return;
        if (h.indexOf(cand) !== -1 || (stripped && stripped.indexOf(cand) !== -1)) {
          score = Math.max(score, 0.95);
        }
        if (stripped && cand.indexOf(stripped) !== -1 && stripped.length >= 3) {
          score = Math.max(score, 0.9);
        }
        // "التحفيظ / القرآن" should still match subject "القرآن"
        tokens(stripped || h).forEach(function (tok) {
          if (tok.length >= 3 && (cand === tok || cand.indexOf(tok) !== -1 || tok.indexOf(cand) !== -1)) {
            score = Math.max(score, 0.85);
          }
        });
        score = Math.max(score, similarity(stripped || h, cand));
      });
      if (score > bestScore) { bestScore = score; best = sub; }
    });
    return bestScore >= 0.55 ? best : null;
  }

  function isGenericHeader(header) {
    var n = normalizeText(header);
    if (!n) return true;
    return /^(col|column|c|عمود)\s*\d*$/.test(n) || !/[\p{L}]/u.test(n);
  }

  /** Numeric sample for one scanned column across rows. */
  function columnValueStats(rows, ci) {
    var nums = [];
    (rows || []).forEach(function (r) {
      var v = r && r.values ? r.values[ci] : null;
      if (v === '' || v == null) return;
      var n = Number(v);
      if (Number.isFinite(n)) nums.push(n);
    });
    if (!nums.length) return null;
    nums.sort(function (a, b) { return a - b; });
    var mid = Math.floor(nums.length / 2);
    var median = nums.length % 2 ? nums[mid] : (nums[mid - 1] + nums[mid]) / 2;
    var sum = nums.reduce(function (a, b) { return a + b; }, 0);
    return {
      count: nums.length,
      max: nums[nums.length - 1],
      min: nums[0],
      median: median,
      mean: sum / nums.length
    };
  }

  function looksLikeExamValues(stats, caMax, examMax) {
    if (!stats || !stats.count) return false;
    // Majority of values above CA max → almost certainly the Exam block.
    return stats.median > caMax || (stats.max > caMax && stats.mean > caMax * 0.85 && stats.max <= examMax + 1);
  }

  function looksLikeCaValues(stats, caMax) {
    if (!stats || !stats.count) return false;
    return stats.max <= caMax && stats.median <= caMax;
  }

  /**
   * Suggest a target id (or '') for each scanned column.
   *
   * @param {Array<string>} columns
   * @param {string} mode
   * @param {Array} subjects
   * @param {object} [limits]
   * @param {Array} [rows] Optional OCR rows — used to tell Exam vs CA by score range.
   * @returns {Array<string>}
   */
  function autoMapColumns(columns, mode, subjects, limits, rows) {
    var lim = limits || {};
    var caMax = Math.max(1, parseInt(lim.ca_total_max, 10) || ((parseInt(lim.max_test, 10) || 20) * 3));
    var examMax = Math.max(1, parseInt(lim.max_exam, 10) || 40);
    var targets = buildTargets(mode, subjects, limits);
    var byId = {};
    targets.forEach(function (t) { byId[t.id] = t; });
    var used = {};
    var result = (columns || []).map(function () { return ''; });

    function take(ci, id, allowDuplicate) {
      if (!id || !byId[id]) return false;
      // totals mode may map CA+Exam columns onto the same subject total (summed on apply).
      if (used[id] && !allowDuplicate) return false;
      used[id] = true;
      result[ci] = id;
      return true;
    }

    function release(ci) {
      var id = result[ci];
      if (id) {
        delete used[id];
        result[ci] = '';
      }
    }

    var maxTest = Math.max(1, parseInt(lim.max_test, 10) || 20);
    var totalMax = Math.max(1, parseInt(lim.total_max, 10) || 100);

    function partsExamIndex(sub) {
      var cols = (sub && sub.columns) || [];
      for (var i = 0; i < cols.length; i++) if (cols[i].kind === 'exam') return i;
      return Math.max(0, cols.length - 1);
    }

    function partsCaIndex(sub, caNumber) {
      var cols = (sub && sub.columns) || [];
      var seen = 0;
      for (var j = 0; j < cols.length; j++) {
        if (cols[j].kind === 'exam') continue;
        seen++;
        if (seen === caNumber) return j;
      }
      return caNumber > 0 ? caNumber - 1 : 0;
    }

    function preferField(sub, f, stats) {
      if (!sub) return null;
      if (mode === 'parts') {
        if (f.exam || (f.unknown && looksLikeExamValues(stats, caMax, examMax))) {
          return sub.key + '|p|' + partsExamIndex(sub);
        }
        if (f.index) {
          return sub.key + '|p|' + partsCaIndex(sub, f.index);
        }
        if (f.ca && !f.index) {
          // Combined CA header without index — leave unmapped (don't invent CA1).
          return null;
        }
        // Unknown small values under a subject: prefer first free CA slot later.
        return null;
      }
      if (mode === 'ca_total') {
        if (f.exam) return sub.key + '|exam';
        if (f.ca) return sub.key + '|ca';
        if (f.unknown && looksLikeExamValues(stats, caMax, examMax)) return sub.key + '|exam';
        if (f.unknown && looksLikeCaValues(stats, caMax)) return sub.key + '|ca';
        if (f.unknown && stats && stats.max > caMax) return sub.key + '|exam';
        return sub.key + '|ca';
      }
      // totals: always one total column per subject
      return sub.key + '|total';
    }

    // 1) Header-based mapping (with value hints when the section word is missing).
    columns.forEach(function (header, ci) {
      var sub = findSubject(header, subjects);
      if (!sub) return;
      var f = detectField(header);
      var stats = columnValueStats(rows, ci);
      take(ci, preferField(sub, f, stats));
    });

    // 2a) totals: map every subject column to that subject's total (duplicates OK → sum on apply).
    if (mode === 'totals' && subjects && subjects.length) {
      columns.forEach(function (header, ci) {
        var sub = findSubject(header, subjects);
        if (!sub) {
          // Positional dual/single block fallback.
          if (columns.length >= subjects.length && isGenericHeader(header)) {
            sub = subjects[ci % subjects.length];
          }
        }
        if (!sub) return;
        if (result[ci] === sub.key + '|total') return;
        release(ci);
        take(ci, sub.key + '|total', true);
      });
    }

    // 2b) Dual-block sheets for ca_total: ~2 columns per subject (CA block + Exam block).
    if (mode === 'ca_total' && subjects && subjects.length && columns.length >= subjects.length * 2) {
      var n = subjects.length;
      var blockCount = Math.floor(columns.length / n);
      if (blockCount >= 2) {
        var blocks = [];
        for (var b = 0; b < 2; b++) {
          var start = b * n;
          var end = start + n;
          var headerExam = 0;
          var headerCa = 0;
          var valueExam = 0;
          var valueCa = 0;
          for (var k = start; k < end; k++) {
            var df = detectField(columns[k] || '');
            if (df.exam) headerExam++;
            if (df.ca) headerCa++;
            var st = columnValueStats(rows, k);
            if (looksLikeExamValues(st, caMax, examMax)) valueExam++;
            if (looksLikeCaValues(st, caMax)) valueCa++;
          }
          blocks.push({
            start: start,
            end: end,
            examScore: headerExam * 3 + valueExam,
            caScore: headerCa * 3 + valueCa
          });
        }
        var examBlock = blocks[0].examScore >= blocks[0].caScore && blocks[0].examScore >= blocks[1].examScore
          ? blocks[0]
          : (blocks[1].examScore >= blocks[1].caScore ? blocks[1] : null);
        var caBlock = examBlock === blocks[0] ? blocks[1] : (examBlock === blocks[1] ? blocks[0] : null);
        // If still unclear, higher median max → exam.
        if (!examBlock || (blocks[0].examScore === blocks[1].examScore && blocks[0].caScore === blocks[1].caScore)) {
          var med0 = 0;
          var med1 = 0;
          var c0 = 0;
          var c1 = 0;
          for (var x = 0; x < n; x++) {
            var s0 = columnValueStats(rows, blocks[0].start + x);
            var s1 = columnValueStats(rows, blocks[1].start + x);
            if (s0) { med0 += s0.median; c0++; }
            if (s1) { med1 += s1.median; c1++; }
          }
          med0 = c0 ? med0 / c0 : 0;
          med1 = c1 ? med1 / c1 : 0;
          examBlock = med0 >= med1 ? blocks[0] : blocks[1];
          caBlock = examBlock === blocks[0] ? blocks[1] : blocks[0];
        }

        function mapBlock(block, asExam) {
          if (!block) return;
          for (var i = 0; i < n; i++) {
            var ci = block.start + i;
            var sub = findSubject(columns[ci] || '', subjects) || subjects[i];
            if (!sub) continue;
            var want = sub.key + (asExam ? '|exam' : '|ca');
            if (result[ci] === want) continue;
            // Only override empty / wrong field for same or unmatched subject.
            var cur = byId[result[ci]];
            if (cur && cur.subjectKey === sub.key && ((asExam && cur.field === 'exam') || (!asExam && cur.field === 'ca'))) {
              continue;
            }
            release(ci);
            take(ci, want);
          }
        }
        mapBlock(caBlock, false);
        mapBlock(examBlock, true);
      }
    }

    // 2c) parts: blocks of N subjects × (CAs + Exam), or subject-grouped runs.
    if (mode === 'parts' && subjects && subjects.length) {
      var sn = subjects.length;
      var partsPerSub = 0;
      subjects.forEach(function (sub) {
        partsPerSub = Math.max(partsPerSub, (sub.columns && sub.columns.length) || ((sub.test_count || 3) + 1));
      });
      // Layout A: repeating field blocks (all CA1s, all CA2s, …, all Exams) each of width N.
      if (partsPerSub > 1 && columns.length >= sn * partsPerSub) {
        for (var pb = 0; pb < partsPerSub; pb++) {
          var pStart = pb * sn;
          if (pStart + sn > columns.length) break;
          var blockStats = [];
          for (var pi = 0; pi < sn; pi++) blockStats.push(columnValueStats(rows, pStart + pi));
          var blockLooksExam = blockStats.filter(function (st) {
            return looksLikeExamValues(st, caMax, examMax);
          }).length >= Math.ceil(sn / 2);
          for (var ps = 0; ps < sn; ps++) {
            var pci = pStart + ps;
            var psub = findSubject(columns[pci] || '', subjects) || subjects[ps];
            if (!psub) continue;
            var wantPart = blockLooksExam || pb === partsPerSub - 1
              ? partsExamIndex(psub)
              : partsCaIndex(psub, pb + 1);
            var wantId = psub.key + '|p|' + wantPart;
            if (result[pci] === wantId) continue;
            var curP = byId[result[pci]];
            if (curP && curP.id === wantId) continue;
            release(pci);
            take(pci, wantId);
          }
        }
      }
      // Fill remaining parts columns by subject + value size.
      columns.forEach(function (header, ci) {
        if (result[ci]) return;
        var sub = findSubject(header, subjects);
        if (!sub) return;
        var f = detectField(header);
        var stats = columnValueStats(rows, ci);
        var id = preferField(sub, f, stats);
        if (id) {
          take(ci, id);
          return;
        }
        // Assign next free CA slot for this subject when values fit CA max.
        if (looksLikeExamValues(stats, caMax, examMax)) {
          take(ci, sub.key + '|p|' + partsExamIndex(sub));
          return;
        }
        var cols = sub.columns || [];
        for (var ci2 = 0; ci2 < cols.length; ci2++) {
          if (cols[ci2].kind === 'exam') continue;
          var caId = sub.key + '|p|' + ci2;
          if (!used[caId] && (!stats || stats.max <= maxTest || looksLikeCaValues(stats, caMax))) {
            take(ci, caId);
            break;
          }
        }
      });
    }

    var mappedCount = result.filter(Boolean).length;

    // 3) Positional fallback: generic/blank headers, or nothing matched at all.
    var freeTargets = targets.filter(function (t) { return !used[t.id]; });
    var cursor = 0;
    columns.forEach(function (header, ci) {
      if (result[ci]) return;
      if (mappedCount > 0 && !isGenericHeader(header)) return;
      while (cursor < freeTargets.length && used[freeTargets[cursor].id]) cursor++;
      if (cursor >= freeTargets.length) return;
      var stats = columnValueStats(rows, ci);
      var cand = freeTargets[cursor];
      if (mode === 'ca_total' && cand && cand.field === 'ca' && looksLikeExamValues(stats, caMax, examMax)) {
        var examAlt = freeTargets.find(function (t, idx) {
          return idx >= cursor && t.field === 'exam' && !used[t.id];
        });
        if (examAlt) cand = examAlt;
      }
      if (mode === 'parts' && cand && cand.field === 'part' && looksLikeExamValues(stats, caMax, examMax)) {
        var examPart = freeTargets.find(function (t, idx) {
          return idx >= cursor && t.field === 'exam' && !used[t.id];
        });
        if (examPart) cand = examPart;
      }
      if (take(ci, cand.id)) {
        while (cursor < freeTargets.length && used[freeTargets[cursor].id]) cursor++;
      }
    });

    // 4) Final pass: CA mappings whose values clearly exceed CA max → flip to Exam.
    if (mode === 'ca_total') {
      result.forEach(function (id, ci) {
        if (!id) return;
        var t = byId[id];
        if (!t || t.field !== 'ca') return;
        var stats = columnValueStats(rows, ci);
        if (!looksLikeExamValues(stats, caMax, examMax)) return;
        var examId = t.subjectKey + '|exam';
        if (used[examId]) {
          var otherCi = result.findIndex(function (x) { return x === examId; });
          if (otherCi >= 0) {
            var otherStats = columnValueStats(rows, otherCi);
            if (looksLikeCaValues(otherStats, caMax) || !looksLikeExamValues(otherStats, caMax, examMax)) {
              result[otherCi] = id;
              result[ci] = examId;
            }
          }
          return;
        }
        release(ci);
        take(ci, examId);
      });
    }

    if (mode === 'parts') {
      result.forEach(function (id, ci) {
        if (!id) return;
        var t = byId[id];
        if (!t || t.field !== 'part') return;
        var stats = columnValueStats(rows, ci);
        if (!looksLikeExamValues(stats, caMax, examMax)) return;
        var sub = subjects.find(function (s) { return s.key === t.subjectKey; });
        if (!sub) return;
        var examId = sub.key + '|p|' + partsExamIndex(sub);
        if (used[examId] && examId !== id) return;
        release(ci);
        take(ci, examId);
      });
    }

    return result;
  }

  /* ----------------------------------------------- Tesseract text → rows */

  /**
   * Heuristic parser for raw OCR text: "3  Aisha Bello  45 38 17 60".
   * Column headers can't be read reliably, so they are left blank (mapped by position).
   */
  function parseTesseractText(text) {
    var lines = asciiDigits(text).split(/\r?\n/);
    var rows = [];
    var width = 0;

    lines.forEach(function (line) {
      line = line.replace(/[|_\[\]{}()]/g, ' ').trim();
      if (!line) return;
      var toks = line.split(/\s+/);
      var number = null;
      var nameParts = [];
      var values = [];
      var seenName = false;
      var hasLetters = /[\p{L}]/u.test(line);
      var first = true;

      toks.forEach(function (tok) {
        var clean = tok.replace(/[^\p{L}\p{N}.\-]/gu, '');
        if (!clean) return;
        var numeric = /^\d+(\.\d+)?$/.test(clean);
        var isFirst = first;
        first = false;
        if (numeric) {
          // A short leading number before the name is the serial/roll number.
          if (isFirst && hasLetters && clean.length <= 3) {
            number = parseInt(clean, 10);
          } else {
            values.push(parseFloat(clean));
          }
        } else if (/[\p{L}]/u.test(clean)) {
          if (values.length === 0) {
            nameParts.push(clean);
            seenName = true;
          }
        }
      });

      if (!values.length) return; // header, title or noise
      if (number === null && values.length < 2) return; // "Class 4" style noise

      width = Math.max(width, values.length);
      rows.push({ number: number, name: nameParts.join(' '), values: values });
    });

    rows.forEach(function (row) {
      while (row.values.length < width) row.values.push(null);
    });
    var columns = [];
    for (var i = 0; i < width; i++) columns.push('');
    return { columns: columns, rows: rows, notes: 'Read on this device with Tesseract. Please check every number.' };
  }

  /* --------------------------------------------------------- browser bits */

  function downscaleImage(file, maxDim, quality) {
    maxDim = maxDim || 1600;
    quality = quality || 0.85;
    return new Promise(function (resolveOuter) {
      var settled = false;
      var timer = null;
      function resolve(value) {
        if (settled) return;
        settled = true;
        if (timer) clearTimeout(timer);
        resolveOuter(value);
      }
      if (typeof document === 'undefined' || !/^image\/(jpeg|png|webp)$/.test(file.type || '')) {
        resolve(file);
        return;
      }
      var url = URL.createObjectURL(file);
      var img = new Image();
      // Never hang the queue on an image the browser can't decode: send the original instead.
      timer = setTimeout(function () {
        URL.revokeObjectURL(url);
        resolve(file);
      }, 10000);
      img.onload = function () {
        URL.revokeObjectURL(url);
        var w = img.naturalWidth;
        var h = img.naturalHeight;
        var scale = Math.min(1, maxDim / Math.max(w, h));
        if (scale >= 1 && file.size <= 2 * 1024 * 1024) {
          resolve(file);
          return;
        }
        var canvas = document.createElement('canvas');
        canvas.width = Math.round(w * scale);
        canvas.height = Math.round(h * scale);
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(function (blob) {
          resolve(blob || file);
        }, 'image/jpeg', quality);
      };
      img.onerror = function () {
        URL.revokeObjectURL(url);
        resolve(file);
      };
      img.src = url;
    });
  }

  var tesseractPromise = null;
  var tesseractWorker = null;

  function loadTesseract() {
    if (typeof window !== 'undefined' && window.Tesseract) return Promise.resolve(window.Tesseract);
    if (tesseractPromise) return tesseractPromise;
    tesseractPromise = new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = TESSERACT_URL;
      s.async = true;
      s.onload = function () { resolve(window.Tesseract); };
      s.onerror = function () {
        tesseractPromise = null;
        reject(new Error('Could not load the on-device reader (check your internet connection).'));
      };
      document.head.appendChild(s);
    });
    return tesseractPromise;
  }

  function runTesseract(blob, onProgress) {
    return loadTesseract().then(function (T) {
      var ready = tesseractWorker
        ? Promise.resolve(tesseractWorker)
        : T.createWorker('ara+eng', 1, {
          logger: function (m) {
            if (m && m.status === 'recognizing text' && typeof m.progress === 'number' && onProgress) {
              onProgress(m.progress);
            }
          }
        }).then(function (w) { tesseractWorker = w; return w; });
      return ready;
    }).then(function (worker) {
      return worker.recognize(blob);
    }).then(function (res) {
      var parsed = parseTesseractText(res && res.data ? res.data.text : '');
      parsed.engine = 'tesseract';
      return parsed;
    });
  }

  /* ----------------------------------------------------------------- queue */

  function wait(ms, cancelRef) {
    return new Promise(function (resolve) {
      var left = ms;
      (function tick() {
        if ((cancelRef && cancelRef.cancelled) || left <= 0) { resolve(); return; }
        var step = Math.min(250, left);
        left -= step;
        setTimeout(tick, step);
      })();
    });
  }

  /**
   * Sequential OCR queue. One image at a time; Gemini first, Tesseract fallback.
   *
   * opts:
   *   gemini(blob, name) -> Promise<{success, data}>   (the AJAX JSON)
   *   geminiReady()      -> boolean
   *   tesseract(blob, onProgress) -> Promise<result>   (defaults to runTesseract)
   *   onChange(item)
   *   paceMs             delay between Gemini calls (default 2500)
   */
  function createQueue(opts) {
    var items = [];
    var cancelRef = { cancelled: false };
    var running = false;
    var geminiOff = '';
    var seq = 0;
    var paceMs = opts.paceMs != null ? opts.paceMs : 2500;
    var tess = opts.tesseract || runTesseract;

    function update(item, patch) {
      Object.keys(patch).forEach(function (k) { item[k] = patch[k]; });
      if (opts.onChange) opts.onChange(item);
    }

    function useTesseract(item, blob, reason) {
      update(item, { status: 'reading', engine: 'tesseract', message: reason || 'Reading on this device…', progress: 0 });
      return tess(blob, function (p) {
        update(item, { progress: p });
      }).then(function (res) {
        update(item, { status: 'done', engine: 'tesseract', result: res, message: res.rows.length + ' rows read on this device' });
      });
    }

    function processItem(item) {
      if (cancelRef.cancelled) { update(item, { status: 'cancelled', message: 'Cancelled' }); return Promise.resolve(); }
      update(item, { status: 'reading', engine: '', message: 'Preparing image…', result: null });

      return downscaleImage(item.file).then(function (blob) {
        var geminiOk = opts.geminiReady && opts.geminiReady() && !geminiOff;
        if (!geminiOk) {
          var why = geminiOff ? geminiMessage(geminiOff) : 'Gemini is not set up — reading on this device…';
          return useTesseract(item, blob, why);
        }

        var attempt = 0;
        function tryGemini() {
          update(item, { status: 'reading', engine: 'gemini', message: attempt ? 'Retrying Gemini…' : 'Reading with Gemini…' });
          return opts.gemini(blob, item.name).then(function (json) {
            if (cancelRef.cancelled) { update(item, { status: 'cancelled', message: 'Cancelled' }); return null; }
            if (json && json.success) {
              update(item, {
                status: 'done',
                engine: 'gemini',
                result: json.data,
                message: json.data.rows.length + ' rows read with Gemini'
              });
              return wait(paceMs, cancelRef);
            }
            var d = (json && json.data) || {};
            var code = d.code || 'api_error';

            if (code === 'rate_limited' && attempt < 3) {
              var secs = Math.min(60, Math.max(d.retry_after || 0, 6 * Math.pow(2, attempt)));
              attempt++;
              update(item, { status: 'waiting', engine: 'gemini', message: 'Gemini is busy — waiting ' + secs + 's…' });
              return wait(secs * 1000, cancelRef).then(function () {
                return cancelRef.cancelled ? null : tryGemini();
              });
            }
            if (code === 'api_error' && attempt < 1) {
              attempt++;
              return wait(2000, cancelRef).then(function () {
                return cancelRef.cancelled ? null : tryGemini();
              });
            }
            if (code === 'no_key' || code === 'bad_key' || code === 'bad_model' || code === 'quota') {
              geminiOff = code;
            }
            return useTesseract(item, blob, geminiMessage(code));
          }, function () {
            return useTesseract(item, blob, 'Network problem reaching Gemini — reading on this device…');
          });
        }
        return tryGemini();
      }).catch(function (err) {
        update(item, { status: 'failed', message: (err && err.message) || 'Could not read this image.' });
      });
    }

    function geminiMessage(code) {
      switch (code) {
        case 'no_key': return 'Gemini is not set up — reading on this device…';
        case 'bad_key': return 'Gemini key was rejected — reading on this device…';
        case 'bad_model': return 'Gemini model name not accepted — reading on this device…';
        case 'quota': return 'Gemini daily free limit reached — reading on this device…';
        case 'rate_limited': return 'Gemini is busy — reading on this device…';
        default: return 'Gemini could not read this — reading on this device…';
      }
    }

    function pump() {
      if (running) return Promise.resolve();
      running = true;
      cancelRef.cancelled = false;
      function next() {
        var item = items.find(function (it) { return it.status === 'queued'; });
        if (!item || cancelRef.cancelled) {
          running = false;
          items.forEach(function (it) {
            if (it.status === 'queued' && cancelRef.cancelled) update(it, { status: 'cancelled', message: 'Cancelled' });
          });
          if (opts.onIdle) opts.onIdle();
          return Promise.resolve();
        }
        return processItem(item).then(next);
      }
      return next();
    }

    return {
      items: items,
      add: function (files) {
        var added = [];
        Array.prototype.forEach.call(files, function (file) {
          var item = {
            id: ++seq,
            file: file,
            name: file.name || ('image-' + seq),
            status: 'queued',
            engine: '',
            message: 'Queued',
            progress: 0,
            result: null
          };
          items.push(item);
          added.push(item);
          if (opts.onChange) opts.onChange(item);
        });
        return added;
      },
      start: pump,
      cancel: function () { cancelRef.cancelled = true; },
      retry: function (item) {
        update(item, { status: 'queued', message: 'Queued', result: null });
        return pump();
      },
      remove: function (item) {
        var i = items.indexOf(item);
        if (i >= 0) items.splice(i, 1);
      },
      resetGemini: function () { geminiOff = ''; },
      isRunning: function () { return running; }
    };
  }

  return {
    asciiDigits: asciiDigits,
    normalizeText: normalizeText,
    similarity: similarity,
    matchStudents: matchStudents,
    buildTargets: buildTargets,
    autoMapColumns: autoMapColumns,
    parseTesseractText: parseTesseractText,
    downscaleImage: downscaleImage,
    loadTesseract: loadTesseract,
    runTesseract: runTesseract,
    createQueue: createQueue
  };
});
