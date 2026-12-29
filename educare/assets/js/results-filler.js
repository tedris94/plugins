(function () {
  'use strict';

  var root = document.getElementById('educare-results-filler');
  if (!root) return;

  var ajaxUrl = root.getAttribute('data-ajax-url');
  var nonce = root.getAttribute('data-nonce');

  var state = {
    step: 1,
    session: null,
    source: '',
    subjects: [],
    students: [],
    ratings: [],
    activeStudentIndex: 0,
    photoUrl: null,
    mode: 'totals', // totals | ca_total | parts
    limits: {
      max_test: 20,
      max_exam: 40,
      ca_total_max: 60,
      total_max: 100,
      test_count: 3,
      ca_maxes: [20, 20, 20]
    }
  };

  var els = {
    alert: document.getElementById('erf-alert'),
    loading: document.getElementById('erf-loading'),
    loadingText: document.getElementById('erf-loading-text'),
    file: document.getElementById('erf-file'),
    dropzone: document.getElementById('erf-dropzone'),
    generate: document.getElementById('erf-generate'),
    classSel: document.getElementById('erf-class'),
    examSel: document.getElementById('erf-exam'),
    yearSel: document.getElementById('erf-year'),
    scoresHeading: document.getElementById('erf-scores-heading'),
    totalsMeta: document.getElementById('erf-totals-meta'),
    modeHint: document.getElementById('erf-mode-hint'),
    modeTotals: document.getElementById('erf-mode-totals'),
    modeCaTotal: document.getElementById('erf-mode-ca-total'),
    modeParts: document.getElementById('erf-mode-parts'),
    totalsHead: document.querySelector('#erf-totals-grid thead'),
    totalsBody: document.querySelector('#erf-totals-grid tbody'),
    photo: document.getElementById('erf-photo'),
    photoPane: document.getElementById('erf-photo-pane'),
    photoPreview: document.getElementById('erf-photo-preview'),
    clearPhoto: document.getElementById('erf-clear-photo'),
    workbench: document.querySelector('.erf-workbench'),
    toSkills: document.getElementById('erf-to-skills'),
    studentList: document.getElementById('erf-student-list'),
    skillsEditor: document.getElementById('erf-skills-editor'),
    toFinish: document.getElementById('erf-to-finish'),
    finishSummary: document.getElementById('erf-finish-summary'),
    splitPreview: document.getElementById('erf-split-preview'),
    build: document.getElementById('erf-build'),
    restart: document.getElementById('erf-restart'),
    presets: document.getElementById('erf-comment-presets'),
    copyClass: document.getElementById('erf-copy-class'),
    copyExam: document.getElementById('erf-copy-exam'),
    copyYear: document.getElementById('erf-copy-year'),
    loadSkillsBtn: document.getElementById('erf-load-skills-btn'),
    skillsModal: document.getElementById('erf-skills-modal'),
    skillsModalClose: document.getElementById('erf-skills-modal-close'),
    skillsModalCancel: document.getElementById('erf-skills-modal-cancel'),
    skillsModalApply: document.getElementById('erf-skills-modal-apply'),
    skillsClass: document.getElementById('erf-skills-class'),
    skillsExam: document.getElementById('erf-skills-exam'),
    skillsYear: document.getElementById('erf-skills-year'),
    skillsReplace: document.getElementById('erf-skills-replace'),
    skillsModalMsg: document.getElementById('erf-skills-modal-msg')
  };

  function showAlert(message, ok) {
    if (!els.alert) return;
    els.alert.hidden = !message;
    els.alert.textContent = message || '';
    els.alert.classList.toggle('is-ok', !!ok);
  }

  function setLoading(on, text) {
    els.loading.hidden = !on;
    if (text) els.loadingText.textContent = text;
  }

  function goToStep(step) {
    state.step = step;
    root.querySelectorAll('.erf-panel').forEach(function (panel) {
      var s = parseInt(panel.getAttribute('data-step'), 10);
      panel.hidden = s !== step;
      panel.classList.toggle('is-active', s === step);
    });
    root.querySelectorAll('[data-step-indicator]').forEach(function (li) {
      var s = parseInt(li.getAttribute('data-step-indicator'), 10);
      li.classList.toggle('is-active', s === step);
      li.classList.toggle('is-done', s < step);
    });
    showAlert('');
  }

  function postForm(action, formData) {
    formData.append('action', action);
    formData.append('nonce', nonce);
    return fetch(ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      body: formData
    }).then(function (res) {
      return res.json();
    });
  }

  function emptyPartsForSubject(sub) {
    var n = (sub.columns && sub.columns.length) ? sub.columns.length : ((sub.test_count || 3) + 1);
    var parts = [];
    for (var i = 0; i < n; i++) parts.push('');
    return parts;
  }

  function shortColTitle(col, idx, examIndex) {
    if (col && col.title) {
      var t = String(col.title);
      // Prefer last segment after common separators for compact headers
      if (t.length > 18) {
        var bits = t.split(/[\s\/]+/);
        t = bits[bits.length - 1] || t;
      }
      return t;
    }
    return idx === examIndex ? 'Exam' : 'CA' + (idx + 1);
  }

  function scoreLimits() {
    var lim = state.limits || {};
    return {
      max_test: Math.max(1, parseInt(lim.max_test, 10) || 20),
      max_exam: Math.max(1, parseInt(lim.max_exam, 10) || 40),
      ca_total_max: Math.max(1, parseInt(lim.ca_total_max, 10) || 60),
      total_max: Math.max(1, parseInt(lim.total_max, 10) || 100),
      test_count: Math.max(1, parseInt(lim.test_count, 10) || 3)
    };
  }

  function modeCopy() {
    var lim = scoreLimits();
    return {
      totals: {
        heading: 'Exam only — total out of ' + lim.total_max,
        hint: 'Only one mark out of ' + lim.total_max + ' per subject. We split it into CA1–CA3 + Exam.'
      },
      ca_total: {
        heading: 'Exam + CA total',
        hint: 'Enter the exam (max ' + lim.max_exam + ') and the combined CA total (max ' + lim.ca_total_max +
          '). We split the CA total into CA1–CA3 and keep your exam score.'
      },
      parts: {
        heading: 'Exam + CA1–CA3',
        hint: 'Enter each CA (max ' + lim.max_test + ') and the Exam (max ' + lim.max_exam +
          ') exactly as scored. Leave blank if not available.'
      }
    };
  }

  function setMode(mode, rerender) {
    state.mode = (mode === 'parts' || mode === 'ca_total') ? mode : 'totals';
    if (els.modeTotals) els.modeTotals.classList.toggle('is-active', state.mode === 'totals');
    if (els.modeCaTotal) els.modeCaTotal.classList.toggle('is-active', state.mode === 'ca_total');
    if (els.modeParts) els.modeParts.classList.toggle('is-active', state.mode === 'parts');
    var copy = modeCopy()[state.mode];
    if (els.scoresHeading) els.scoresHeading.textContent = copy.heading;
    if (els.modeHint) els.modeHint.textContent = copy.hint;
    if (rerender !== false) renderScoresGrid();
  }

  function testCountFor(sub) {
    return Math.max(1, sub && sub.test_count ? sub.test_count : scoreLimits().test_count);
  }

  function examMaxFor(sub) {
    if (sub && sub.max_exam != null) return Math.max(1, parseInt(sub.max_exam, 10) || scoreLimits().max_exam);
    if (sub && sub.columns) {
      var examCol = sub.columns.find(function (c) { return c.kind === 'exam'; });
      if (examCol && examCol.max != null) return Math.max(1, parseInt(examCol.max, 10) || scoreLimits().max_exam);
    }
    return scoreLimits().max_exam;
  }

  function caTotalMax(sub) {
    if (sub && sub.ca_total_max != null) {
      return Math.max(1, parseInt(sub.ca_total_max, 10) || scoreLimits().ca_total_max);
    }
    if (sub && sub.columns && sub.columns.length) {
      var sum = 0;
      var any = false;
      sub.columns.forEach(function (c) {
        if (c.kind === 'test' && c.max != null) {
          sum += parseInt(c.max, 10) || 0;
          any = true;
        }
      });
      if (any) return Math.max(1, sum);
    }
    return scoreLimits().ca_total_max;
  }

  function partMaxFor(sub, col, ci) {
    if (col && col.max != null) return Math.max(1, parseInt(col.max, 10) || 1);
    if (col && col.kind === 'exam') return examMaxFor(sub);
    return scoreLimits().max_test;
  }

  function ensureCaPair(stu, sub) {
    if (!stu.ca_totals) stu.ca_totals = {};
    if (!stu.ca_totals[sub.key]) stu.ca_totals[sub.key] = ['', ''];
    return stu.ca_totals[sub.key];
  }

  function pairHasValue(pair) {
    return !!pair && pair.some(function (v) {
      return v !== '' && v !== null && v !== undefined && String(v).trim() !== '';
    });
  }

  function applyTemplatePayload(data) {
    state.session = data.session;
    state.source = data.source || '';
    state.subjects = data.subjects || [];
    state.ratings = data.ratings || [];
    if (data.limits && typeof data.limits === 'object') {
      state.limits = Object.assign({}, state.limits, data.limits);
    } else if (state.subjects[0]) {
      var s0 = state.subjects[0];
      state.limits = Object.assign({}, state.limits, {
        max_test: s0.max_test != null ? s0.max_test : state.limits.max_test,
        max_exam: s0.max_exam != null ? s0.max_exam : state.limits.max_exam,
        ca_total_max: s0.ca_total_max != null ? s0.ca_total_max : state.limits.ca_total_max,
        test_count: s0.test_count != null ? s0.test_count : state.limits.test_count
      });
    }
    state.students = (data.students || []).map(function (stu) {
      var scores = {};
      var incoming = stu.scores || {};
      Object.keys(incoming).forEach(function (k) {
        scores[k] = Array.isArray(incoming[k]) ? incoming[k].slice() : incoming[k];
      });
      var caTotals = {};
      var incomingCa = stu.ca_totals || {};
      Object.keys(incomingCa).forEach(function (k) {
        caTotals[k] = Array.isArray(incomingCa[k]) ? incomingCa[k].slice() : ['', ''];
      });
      return {
        row: stu.row,
        roll_no: stu.roll_no || '',
        regi_no: stu.regi_no || '',
        name: stu.name || '',
        totals: Object.assign({}, stu.totals || {}),
        scores: scores,
        ca_totals: caTotals,
        ratings: Object.assign({}, stu.ratings || {}),
        comment: stu.comment || ''
      };
    });
    state.activeStudentIndex = 0;
    setMode(data.preferred_mode === 'parts' ? 'parts' : 'totals', false);
    renderScoresGrid();
    renderStudentList();
    renderSkillsEditor();
    goToStep(2);
    var modeNote = state.mode === 'parts'
      ? ' (CA scores detected — using Exam + CA1–CA3 mode)'
      : '';
    var skillsNote = '';
    if (data.skills_from && data.skills_from.matched) {
      skillsNote = ' · copied skills for ' + data.skills_from.matched +
        ' student(s) from ' + data.skills_from.class + ' / ' + data.skills_from.exam +
        (data.skills_from.year ? ' / ' + data.skills_from.year : '');
    }
    showAlert(
      'Loaded ' + state.students.length + ' students · ' + state.subjects.length + ' subjects' +
        (state.source ? ' · ' + state.source : '') + modeNote + skillsNote,
      true
    );
  }

  function skillsSummary(data) {
    return 'Matched ' + (data.matched || 0) + ' of ' + state.students.length +
      ' students from ' + data.class + ' / ' + data.exam +
      (data.year ? ' / ' + data.year : '') +
      ' · ratings for ' + (data.with_ratings || 0) +
      ' · comments for ' + (data.with_comments || 0);
  }

  function applyPreviousSkills(payload) {
    var list = payload && payload.students;
    if (!Array.isArray(list)) return 0;
    var n = Math.min(list.length, state.students.length);
    for (var i = 0; i < n; i++) {
      var incoming = list[i] || {};
      // Server returns the merged ratings/comment for each student.
      state.students[i].ratings = (incoming.ratings && typeof incoming.ratings === 'object')
        ? Object.assign({}, incoming.ratings)
        : (state.students[i].ratings || {});
      if (Object.prototype.hasOwnProperty.call(incoming, 'comment')) {
        state.students[i].comment = incoming.comment || '';
      }
    }
    renderStudentList();
    renderSkillsEditor();
    return n;
  }

  function subjectHasParts(stu, subKey) {
    var parts = stu.scores && stu.scores[subKey];
    if (!parts || !parts.length) return false;
    return parts.some(function (v) {
      return v !== '' && v !== null && v !== undefined && String(v).trim() !== '';
    });
  }

  function subjectHasTotal(stu, subKey) {
    var v = stu.totals && stu.totals[subKey];
    return v !== '' && v !== null && v !== undefined && String(v).trim() !== '';
  }

  function subjectHasInMode(stu, sub) {
    if (state.mode === 'parts') return subjectHasParts(stu, sub.key);
    if (state.mode === 'ca_total') return pairHasValue(stu.ca_totals && stu.ca_totals[sub.key]);
    return subjectHasTotal(stu, sub.key);
  }

  function countFilledStudents() {
    var n = 0;
    state.students.forEach(function (stu) {
      var has = state.subjects.some(function (sub) {
        return subjectHasInMode(stu, sub);
      });
      if (has) n++;
    });
    return n;
  }

  function validateScores() {
    var invalid = [];
    state.students.forEach(function (stu, si) {
      state.subjects.forEach(function (sub) {
        if (state.mode === 'totals') {
          var raw = stu.totals[sub.key];
          if (raw === '' || raw === null || raw === undefined) return;
          var num = Number(raw);
          var totalMax = scoreLimits().total_max;
          if (!Number.isFinite(num) || num < 0 || num > totalMax) {
            invalid.push({ si: si, subject: sub.key, part: 'total' });
          }
          return;
        }
        if (state.mode === 'ca_total') {
          var pair = (stu.ca_totals && stu.ca_totals[sub.key]) || ['', ''];
          var limits = [caTotalMax(sub), examMaxFor(sub)];
          [0, 1].forEach(function (pi) {
            var rawPair = pair[pi];
            if (rawPair === '' || rawPair === null || rawPair === undefined) return;
            var n2 = Number(rawPair);
            if (!Number.isFinite(n2) || n2 < 0 || n2 > limits[pi]) {
              invalid.push({ si: si, subject: sub.key, part: pi, max: limits[pi] });
            }
          });
          return;
        }
        var parts = stu.scores[sub.key] || [];
        (sub.columns || []).forEach(function (col, ci) {
          var raw = parts[ci];
          if (raw === '' || raw === null || raw === undefined) return;
          var num = Number(raw);
          var max = partMaxFor(sub, col, ci);
          if (!Number.isFinite(num) || num < 0 || num > max) {
            invalid.push({ si: si, subject: sub.key, part: ci, max: max });
          }
        });
      });
    });
    return invalid;
  }

  function renderScoresGrid() {
    if (state.mode === 'parts') {
      renderPartsGrid();
    } else if (state.mode === 'ca_total') {
      renderCaTotalGrid();
    } else {
      renderTotalsGrid();
    }
    updateScoresMeta();
  }

  function renderCaTotalGrid() {
    var top = '<tr><th class="erf-sticky" rowspan="2">Student</th>';
    var subRow = '<tr class="erf-subhead">';
    state.subjects.forEach(function (subject) {
      top += '<th class="erf-group" colspan="2" title="' + escapeAttr(subject.key) + '">' +
        escapeHtml(subject.label || subject.key) + '</th>';
      subRow += '<th>CA total (max ' + caTotalMax(subject) + ')</th><th>Exam (max ' + examMaxFor(subject) + ')</th>';
    });
    top += '</tr>';
    subRow += '</tr>';
    els.totalsHead.innerHTML = top + subRow;

    var body = '';
    state.students.forEach(function (stu, si) {
      body += '<tr data-si="' + si + '"><th class="erf-sticky" scope="row"><span class="erf-sn">' +
        (si + 1) + '.</span>' + escapeHtml(stu.name) + '</th>';
      state.subjects.forEach(function (subject) {
        var pair = ensureCaPair(stu, subject);
        [0, 1].forEach(function (pi) {
          var val = pair[pi];
          var shown = (val === undefined || val === null) ? '' : String(val);
          var max = pi === 0 ? caTotalMax(subject) : examMaxFor(subject);
          var cls = pi === 1 ? ' class="erf-part-exam"' : '';
          body += '<td><input type="number" min="0" max="' + max + '" step="1" inputmode="numeric"' + cls +
            ' data-si="' + si + '" data-subject="' + escapeAttr(subject.key) +
            '" data-kind="catotal" data-part="' + pi + '" data-max="' + max + '" value="' +
            escapeAttr(shown) + '"></td>';
        });
      });
      body += '</tr>';
    });
    els.totalsBody.innerHTML = body;
  }

  function renderTotalsGrid() {
    var headHtml = '<tr><th class="erf-sticky">Student</th>';
    state.subjects.forEach(function (sub) {
      headHtml += '<th title="' + escapeAttr(sub.key) + '">' + escapeHtml(sub.label || sub.key) + '</th>';
    });
    headHtml += '</tr>';
    els.totalsHead.innerHTML = headHtml;

    var body = '';
    state.students.forEach(function (stu, si) {
      body += '<tr data-si="' + si + '"><th class="erf-sticky" scope="row"><span class="erf-sn">' +
        (si + 1) + '.</span>' + escapeHtml(stu.name) + '</th>';
      state.subjects.forEach(function (sub) {
        var val = stu.totals[sub.key];
        var shown = (val === undefined || val === null) ? '' : String(val);
        var tMax = scoreLimits().total_max;
        body += '<td><input type="number" min="0" max="' + tMax + '" step="1" inputmode="numeric" ' +
          'data-si="' + si + '" data-subject="' + escapeAttr(sub.key) +
          '" data-kind="total" data-max="' + tMax + '" value="' +
          escapeAttr(shown) + '"></td>';
      });
      body += '</tr>';
    });
    els.totalsBody.innerHTML = body;
  }

  function renderPartsGrid() {
    var top = '<tr><th class="erf-sticky" rowspan="2">Student</th>';
    var sub = '<tr class="erf-subhead">';
    state.subjects.forEach(function (subject) {
      var cols = subject.columns || [];
      var span = Math.max(1, cols.length);
      top += '<th class="erf-group" colspan="' + span + '" title="' + escapeAttr(subject.key) + '">' +
        escapeHtml(subject.label || subject.key) + '</th>';
      cols.forEach(function (col, ci) {
        var maxLabel = partMaxFor(subject, col, ci);
        sub += '<th>' + escapeHtml(shortColTitle(col, ci, subject.exam_index)) +
          ' (max ' + maxLabel + ')</th>';
      });
    });
    top += '</tr>';
    sub += '</tr>';
    els.totalsHead.innerHTML = top + sub;

    var body = '';
    state.students.forEach(function (stu, si) {
      body += '<tr data-si="' + si + '"><th class="erf-sticky" scope="row"><span class="erf-sn">' +
        (si + 1) + '.</span>' + escapeHtml(stu.name) + '</th>';
      state.subjects.forEach(function (subject) {
        if (!stu.scores[subject.key]) {
          stu.scores[subject.key] = emptyPartsForSubject(subject);
        }
        var parts = stu.scores[subject.key];
        (subject.columns || []).forEach(function (col, ci) {
          var val = parts[ci];
          var shown = (val === undefined || val === null) ? '' : String(val);
          var max = partMaxFor(subject, col, ci);
          var cls = col.kind === 'exam' ? ' class="erf-part-exam"' : '';
          body += '<td><input type="number" min="0" max="' + max + '" step="1" inputmode="numeric"' + cls +
            ' data-si="' + si + '" data-subject="' + escapeAttr(subject.key) +
            '" data-kind="part" data-part="' + ci + '" data-max="' + max + '" value="' +
            escapeAttr(shown) + '"></td>';
        });
      });
      body += '</tr>';
    });
    els.totalsBody.innerHTML = body;
  }

  function updateScoresMeta() {
    var filled = countFilledStudents();
    var tip = state.mode === 'totals'
      ? 'Tip: paste a block from Excel'
      : 'Tip: paste a block from Excel across the cells';
    els.totalsMeta.textContent =
      filled + ' / ' + state.students.length + ' students have scores · ' + tip;
  }

  function renderStudentList() {
    els.studentList.innerHTML = state.students.map(function (stu, si) {
      return '<button type="button" data-si="' + si + '"' +
        (si === state.activeStudentIndex ? ' class="is-active"' : '') + '>' +
        escapeHtml((si + 1) + '. ' + stu.name) + '</button>';
    }).join('');
  }

  function groupedRatings() {
    var groups = {};
    state.ratings.forEach(function (r) {
      var g = r.group || 'Ratings';
      if (!groups[g]) groups[g] = [];
      groups[g].push(r);
    });
    return groups;
  }

  function renderSkillsEditor() {
    var stu = state.students[state.activeStudentIndex];
    if (!stu) {
      els.skillsEditor.innerHTML = '<p class="erf-empty">Select a student to edit ratings.</p>';
      return;
    }

    var html = '<h3>' + escapeHtml(stu.name) + '</h3>';
    if (!state.ratings.length) {
      html += '<p class="erf-meta">No rating columns in this template. You can still add a comment.</p>';
    } else {
      html += '<div class="erf-rating-groups">';
      var groups = groupedRatings();
      Object.keys(groups).forEach(function (gName) {
        html += '<div class="erf-rating-group"><h4>' + escapeHtml(gName) + '</h4>';
        groups[gName].forEach(function (r) {
          var key = String(r.index);
          var val = stu.ratings[key] != null ? stu.ratings[key] : '';
          html += '<div class="erf-rating-row"><label>' + escapeHtml(r.item || r.header) + '</label>' +
            '<select data-rating-col="' + escapeAttr(key) + '">' +
            '<option value="">—</option>';
          for (var n = 5; n >= 1; n--) {
            html += '<option value="' + n + '"' + (String(val) === String(n) ? ' selected' : '') + '>' + n + '</option>';
          }
          html += '</select></div>';
        });
        html += '</div>';
      });
      html += '</div>';
    }

    html += '<div class="erf-comment-box"><label for="erf-comment-field">Master/Mistress comment</label>' +
      '<textarea id="erf-comment-field" rows="3">' + escapeHtml(stu.comment || '') + '</textarea></div>';

    els.skillsEditor.innerHTML = html;
  }

  function clientPreviewSplits() {
    function split(total, seed, testCount, maxTest, maxExam) {
      var lim = scoreLimits();
      maxTest = Math.max(1, maxTest || lim.max_test);
      maxExam = Math.max(1, maxExam || lim.max_exam);
      total = Math.max(0, Math.min(lim.total_max, Math.round(Number(total) || 0)));
      if (!total) return null;
      testCount = testCount || lim.test_count;
      var h = 0;
      var s = String(seed);
      for (var i = 0; i < s.length; i++) h = ((h << 5) - h + s.charCodeAt(i)) | 0;
      var frac = (maxExam / Math.max(1, lim.total_max)) * 0.85 + (Math.abs(h) % 23) * 0.004;
      var exam = Math.round(total * frac);
      exam = Math.max(1, Math.min(maxExam, exam));
      if (total - exam > testCount * maxTest) exam = total - testCount * maxTest;
      var left = total - exam;
      var tests = [];
      var base = Math.floor(left / testCount);
      var rem = left % testCount;
      for (var t = 0; t < testCount; t++) tests.push(base + (t < rem ? 1 : 0));
      var guard = 0;
      while (exam <= Math.max.apply(null, tests) && guard < maxExam) {
        guard++;
        var maxIdx = 0;
        for (t = 1; t < testCount; t++) if (tests[t] > tests[maxIdx]) maxIdx = t;
        if (tests[maxIdx] <= 0) break;
        if (exam < maxExam) { tests[maxIdx]--; exam++; }
        else { tests[maxIdx]--; }
      }
      var sum = tests.reduce(function (a, b) { return a + b; }, 0) + exam;
      return { tests: tests, exam: exam, total: sum };
    }

    var lines = [];
    var shown = 0;
    for (var si = 0; si < state.students.length && shown < 8; si++) {
      var stu = state.students[si];
      state.subjects.forEach(function (sub) {
        if (shown >= 8) return;
        if (state.mode === 'ca_total') {
          var pair = stu.ca_totals && stu.ca_totals[sub.key];
          if (!pairHasValue(pair)) return;
          var caV = (pair[0] === '' || pair[0] == null) ? '—' : pair[0];
          var exV = (pair[1] === '' || pair[1] == null) ? '—' : pair[1];
          lines.push(
            stu.name + ' · ' + (sub.label || sub.key) + ': CA total ' + caV +
            ' → split into CA1–CA' + testCountFor(sub) + ' on build, Exam ' + exV
          );
          shown++;
          return;
        }
        if (state.mode === 'parts') {
          if (!subjectHasParts(stu, sub.key)) return;
          var parts = stu.scores[sub.key] || [];
          var shownParts = parts.map(function (v) { return (v === '' || v == null) ? '—' : v; });
          lines.push(stu.name + ' · ' + (sub.label || sub.key) + ' (as scored): ' + shownParts.join(' + '));
          shown++;
          return;
        }
        var raw = stu.totals[sub.key];
        if (raw === '' || raw == null) return;
        var p = split(
          raw,
          (stu.regi_no || '') + '|' + sub.key + '|' + stu.row,
          testCountFor(sub),
          sub.max_test != null ? sub.max_test : scoreLimits().max_test,
          examMaxFor(sub)
        );
        if (!p) return;
        lines.push(
          stu.name + ' · ' + (sub.label || sub.key) + ' (auto-split): ' +
          p.tests.join(' + ') + ' + exam ' + p.exam + ' = ' + p.total
        );
        shown++;
      });
    }
    if (!lines.length) return 'No scores entered yet.';
    return 'Preview:\n' + lines.join('\n');
  }

  function buildPayload() {
    return {
      mode: state.mode,
      students: state.students.map(function (stu) {
        var totals = {};
        var scores = {};
        var caTotals = {};

        // Only the active entry mode is sent, so values typed in another mode never leak in.
        if (state.mode === 'totals') {
          Object.keys(stu.totals || {}).forEach(function (k) {
            var v = stu.totals[k];
            if (v === '' || v == null) return;
            totals[k] = Number(v);
          });
        } else if (state.mode === 'ca_total') {
          Object.keys(stu.ca_totals || {}).forEach(function (k) {
            var pair = stu.ca_totals[k];
            if (!pairHasValue(pair)) return;
            caTotals[k] = pair.map(function (v) {
              return (v === '' || v == null) ? '' : Number(v);
            });
          });
        } else {
          Object.keys(stu.scores || {}).forEach(function (k) {
            var parts = stu.scores[k];
            if (!Array.isArray(parts)) return;
            var out = parts.map(function (v) {
              if (v === '' || v == null) return '';
              return Number(v);
            });
            if (out.some(function (v) { return v !== ''; })) scores[k] = out;
          });
        }

        return {
          row: stu.row,
          totals: totals,
          scores: scores,
          ca_totals: caTotals,
          ratings: stu.ratings,
          comment: stu.comment || ''
        };
      })
    };
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function escapeAttr(str) {
    return escapeHtml(str).replace(/'/g, '&#39;');
  }

  function markInvalid(si, subject, part) {
    var inputs = els.totalsBody.querySelectorAll('input[data-si="' + si + '"]');
    inputs.forEach(function (el) {
      if (el.getAttribute('data-subject') !== subject) return;
      if (part === 'total' && el.getAttribute('data-kind') === 'total') {
        el.classList.add('is-invalid');
      } else if (part !== 'total' && String(el.getAttribute('data-part')) === String(part)) {
        el.classList.add('is-invalid');
      }
    });
  }

  function chooseEntryMode(mode) {
    setMode(mode);
    // Keep AI scan in sync when the user switches mode before/while reviewing.
    var hasDone = scan.queue && scan.queue.items.some(function (it) { return it.status === 'done'; });
    scan.mode = mode;
    updateScanModeBanner();
    if (hasDone && scan.view === 'review') {
      buildReview();
      renderReview();
      setReviewStatus('Remapped columns for ' + modeLabel(mode) + '.', 'ok');
    }
  }

  // Events
  if (els.modeTotals) {
    els.modeTotals.addEventListener('click', function () { chooseEntryMode('totals'); });
  }
  if (els.modeCaTotal) {
    els.modeCaTotal.addEventListener('click', function () { chooseEntryMode('ca_total'); });
  }
  if (els.modeParts) {
    els.modeParts.addEventListener('click', function () { chooseEntryMode('parts'); });
  }

  els.dropzone.addEventListener('click', function () { els.file.click(); });
  els.dropzone.addEventListener('dragover', function (e) {
    e.preventDefault();
    els.dropzone.classList.add('is-drag');
  });
  els.dropzone.addEventListener('dragleave', function () {
    els.dropzone.classList.remove('is-drag');
  });
  els.dropzone.addEventListener('drop', function (e) {
    e.preventDefault();
    els.dropzone.classList.remove('is-drag');
    if (e.dataTransfer.files && e.dataTransfer.files[0]) {
      uploadFile(e.dataTransfer.files[0]);
    }
  });
  els.file.addEventListener('change', function () {
    if (els.file.files && els.file.files[0]) uploadFile(els.file.files[0]);
  });

  function uploadFile(file) {
    var fd = new FormData();
    fd.append('template_file', file);
    setLoading(true, 'Reading template…');
    postForm('educare_filler_parse_template', fd)
      .then(function (json) {
        setLoading(false);
        if (!json || !json.success) {
          showAlert((json && json.data && json.data.message) || 'Could not read template.');
          return;
        }
        applyTemplatePayload(json.data);
      })
      .catch(function () {
        setLoading(false);
        showAlert('Network error while uploading.');
      });
  }

  els.generate.addEventListener('click', function () {
    var fd = new FormData();
    fd.append('class', els.classSel.value || '');
    fd.append('exam', els.examSel.value || '');
    fd.append('year', els.yearSel.value || '');
    if (!els.classSel.value) {
      showAlert('Please select a class.');
      return;
    }
    var copyClass = (els.copyClass && els.copyClass.value) || '';
    var copyExam = (els.copyExam && els.copyExam.value) || '';
    var copyYear = (els.copyYear && els.copyYear.value) || '';
    if (!copyClass && els.classSel.value) copyClass = els.classSel.value;
    if (copyExam) {
      fd.append('copy_class', copyClass);
      fd.append('copy_exam', copyExam);
      fd.append('copy_year', copyYear);
    } else if (els.copyClass && els.copyClass.value) {
      showAlert('Select the previous exam to copy skills from, or clear the previous class.');
      return;
    }
    setLoading(true, 'Generating template…');
    postForm('educare_filler_create_template', fd)
      .then(function (json) {
        setLoading(false);
        if (!json || !json.success) {
          showAlert((json && json.data && json.data.message) || 'Could not generate template.');
          return;
        }
        applyTemplatePayload(json.data);
      })
      .catch(function () {
        setLoading(false);
        showAlert('Network error while generating.');
      });
  });

  function skillsModalMsg(text, ok) {
    if (!els.skillsModalMsg) return;
    els.skillsModalMsg.hidden = !text;
    els.skillsModalMsg.textContent = text || '';
    els.skillsModalMsg.classList.toggle('is-ok', !!ok);
  }

  function openSkillsModal() {
    if (!state.students.length) {
      showAlert('Load a template first.');
      return;
    }
    skillsModalMsg('');
    if (els.skillsClass && !els.skillsClass.value && els.classSel && els.classSel.value) {
      els.skillsClass.value = els.classSel.value;
    }
    if (els.skillsYear && !els.skillsYear.value && els.yearSel && els.yearSel.value) {
      els.skillsYear.value = els.yearSel.value;
    }
    if (els.skillsModal) els.skillsModal.hidden = false;
  }

  function closeSkillsModal() {
    if (els.skillsModal) els.skillsModal.hidden = true;
  }

  function loadPreviousSkills() {
    var cls = els.skillsClass ? els.skillsClass.value : '';
    var exam = els.skillsExam ? els.skillsExam.value : '';
    var year = els.skillsYear ? els.skillsYear.value : '';
    if (!cls || !exam) {
      skillsModalMsg('Select the previous Class and Exam.');
      return;
    }
    flushComment();
    var fd = new FormData();
    fd.append('class', cls);
    fd.append('exam', exam);
    fd.append('year', year);
    fd.append('replace', (els.skillsReplace && els.skillsReplace.checked) ? '1' : '0');
    fd.append('students', JSON.stringify(state.students.map(function (stu) {
      return {
        roll_no: stu.roll_no || '',
        regi_no: stu.regi_no || '',
        name: stu.name || '',
        ratings: stu.ratings || {},
        comment: stu.comment || ''
      };
    })));
    fd.append('ratings', JSON.stringify(state.ratings || []));
    skillsModalMsg('Loading…');
    els.skillsModalApply.disabled = true;
    postForm('educare_filler_load_previous_skills', fd)
      .then(function (json) {
        els.skillsModalApply.disabled = false;
        if (!json || !json.success) {
          skillsModalMsg((json && json.data && json.data.message) || 'Could not load previous skills.');
          return;
        }
        applyPreviousSkills(json.data);
        closeSkillsModal();
        showAlert(skillsSummary(json.data), true);
      })
      .catch(function () {
        els.skillsModalApply.disabled = false;
        skillsModalMsg('Network error while loading skills.');
      });
  }

  if (els.loadSkillsBtn) {
    els.loadSkillsBtn.addEventListener('click', openSkillsModal);
  }
  if (els.skillsModalClose) els.skillsModalClose.addEventListener('click', closeSkillsModal);
  if (els.skillsModalCancel) els.skillsModalCancel.addEventListener('click', closeSkillsModal);
  if (els.skillsModal) {
    els.skillsModal.addEventListener('mousedown', function (e) {
      if (e.target === els.skillsModal) closeSkillsModal();
    });
  }
  if (els.skillsModalApply) {
    els.skillsModalApply.addEventListener('click', loadPreviousSkills);
  }

  els.totalsBody.addEventListener('input', function (e) {
    var input = e.target;
    if (!input.matches('input[data-subject]')) return;
    var si = parseInt(input.getAttribute('data-si'), 10);
    var subject = input.getAttribute('data-subject');
    var kind = input.getAttribute('data-kind');
    var val = input.value.trim();
    var stu = state.students[si];
    if (!stu) return;

    if (kind === 'catotal') {
      var pi = parseInt(input.getAttribute('data-part'), 10);
      var capMax = parseInt(input.getAttribute('data-max'), 10) || scoreLimits().ca_total_max;
      var subObj = state.subjects.find(function (s) { return s.key === subject; });
      var pairRef = ensureCaPair(stu, subObj || { key: subject, test_count: 3 });
      if (val === '') {
        pairRef[pi] = '';
        input.classList.remove('is-invalid');
      } else {
        pairRef[pi] = val;
        var cn = Number(val);
        input.classList.toggle('is-invalid', !Number.isFinite(cn) || cn < 0 || cn > capMax);
      }
    } else if (kind === 'part') {
      var part = parseInt(input.getAttribute('data-part'), 10);
      var max = parseInt(input.getAttribute('data-max'), 10) || scoreLimits().max_test;
      if (!stu.scores[subject]) {
        var sub = state.subjects.find(function (s) { return s.key === subject; });
        stu.scores[subject] = emptyPartsForSubject(sub || { test_count: 3 });
      }
      if (val === '') {
        stu.scores[subject][part] = '';
        input.classList.remove('is-invalid');
      } else {
        stu.scores[subject][part] = val;
        var num = Number(val);
        input.classList.toggle('is-invalid', !Number.isFinite(num) || num < 0 || num > max);
      }
    } else {
      if (val === '') {
        delete stu.totals[subject];
        input.classList.remove('is-invalid');
      } else {
        stu.totals[subject] = val;
        var n = Number(val);
        input.classList.toggle('is-invalid', !Number.isFinite(n) || n < 0 || n > scoreLimits().total_max);
      }
    }
    updateScoresMeta();
  });

  // Paste TSV into current grid
  els.totalsBody.addEventListener('paste', function (e) {
    var target = e.target;
    if (!target.matches('input[data-subject]')) return;
    var clip = (e.clipboardData || window.clipboardData).getData('text');
    if (!clip || (clip.indexOf('\t') === -1 && clip.indexOf('\n') === -1)) return;
    e.preventDefault();

    var startSi = parseInt(target.getAttribute('data-si'), 10);
    var startSub = target.getAttribute('data-subject');
    var startSubIdx = state.subjects.findIndex(function (s) { return s.key === startSub; });
    if (startSubIdx < 0) return;

    var rows = clip.replace(/\r/g, '').split('\n').filter(function (r) { return r.length; });

    if (state.mode === 'totals') {
      rows.forEach(function (row, ri) {
        var cells = row.split('\t');
        cells.forEach(function (cell, ci) {
          var si = startSi + ri;
          var subIdx = startSubIdx + ci;
          if (!state.students[si] || !state.subjects[subIdx]) return;
          var subject = state.subjects[subIdx].key;
          var cleaned = cell.trim();
          if (cleaned === '') delete state.students[si].totals[subject];
          else state.students[si].totals[subject] = cleaned;
        });
      });
    } else if (state.mode === 'ca_total') {
      // Flatten: subject0.CAtotal, subject0.Exam, subject1.CAtotal, subject1.Exam …
      var flatCa = [];
      state.subjects.forEach(function (sub) {
        flatCa.push({ subject: sub.key, part: 0, subRef: sub });
        flatCa.push({ subject: sub.key, part: 1, subRef: sub });
      });
      var startCaPart = parseInt(target.getAttribute('data-part'), 10) || 0;
      var startCaFlat = 0;
      for (var k = 0; k < flatCa.length; k++) {
        if (flatCa[k].subject === startSub && flatCa[k].part === startCaPart) {
          startCaFlat = k;
          break;
        }
      }
      rows.forEach(function (row, ri) {
        var cells = row.split('\t');
        cells.forEach(function (cell, ci) {
          var si = startSi + ri;
          var ref = flatCa[startCaFlat + ci];
          if (!state.students[si] || !ref) return;
          var pairRef = ensureCaPair(state.students[si], ref.subRef);
          var cleaned = cell.trim();
          pairRef[ref.part] = cleaned === '' ? '' : cleaned;
        });
      });
    } else {
      // Flatten part columns: subject0.CA1, subject0.CA2, … subject1.CA1…
      var flat = [];
      state.subjects.forEach(function (sub) {
        (sub.columns || []).forEach(function (col, ci) {
          flat.push({ subject: sub.key, part: ci, subRef: sub });
        });
      });
      var startPart = parseInt(target.getAttribute('data-part'), 10) || 0;
      var startFlat = 0;
      for (var i = 0; i < flat.length; i++) {
        if (flat[i].subject === startSub && flat[i].part === startPart) {
          startFlat = i;
          break;
        }
      }
      rows.forEach(function (row, ri) {
        var cells = row.split('\t');
        cells.forEach(function (cell, ci) {
          var si = startSi + ri;
          var flatIdx = startFlat + ci;
          if (!state.students[si] || !flat[flatIdx]) return;
          var ref = flat[flatIdx];
          if (!state.students[si].scores[ref.subject]) {
            state.students[si].scores[ref.subject] = emptyPartsForSubject(ref.subRef);
          }
          var cleaned = cell.trim();
          state.students[si].scores[ref.subject][ref.part] = cleaned === '' ? '' : cleaned;
        });
      });
    }
    renderScoresGrid();
  });

  els.photo.addEventListener('change', function () {
    var file = els.photo.files && els.photo.files[0];
    if (!file) return;
    if (state.photoUrl) URL.revokeObjectURL(state.photoUrl);
    state.photoUrl = URL.createObjectURL(file);
    els.photoPreview.src = state.photoUrl;
    els.photoPane.hidden = false;
    els.clearPhoto.hidden = false;
    els.workbench.classList.add('has-photo');
  });

  els.clearPhoto.addEventListener('click', function () {
    if (state.photoUrl) URL.revokeObjectURL(state.photoUrl);
    state.photoUrl = null;
    els.photo.value = '';
    els.photoPreview.removeAttribute('src');
    els.photoPane.hidden = true;
    els.clearPhoto.hidden = true;
    els.workbench.classList.remove('has-photo');
  });

  els.toSkills.addEventListener('click', function () {
    var bad = validateScores();
    if (bad.length) {
      var lim = scoreLimits();
      showAlert(
        state.mode === 'parts'
          ? 'Fix invalid scores (each CA max ' + lim.max_test + ', Exam max ' + lim.max_exam + ').'
          : state.mode === 'ca_total'
            ? 'Fix invalid scores (CA total max ' + lim.ca_total_max + ', Exam max ' + lim.max_exam + ').'
            : 'Fix invalid totals (must be 0–' + lim.total_max + ').'
      );
      bad.forEach(function (b) {
        markInvalid(b.si, b.subject, b.part);
      });
      return;
    }
    if (countFilledStudents() === 0) {
      showAlert('Enter at least one score before continuing.');
      return;
    }
    renderStudentList();
    renderSkillsEditor();
    goToStep(3);
  });

  els.studentList.addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-si]');
    if (!btn) return;
    flushComment();
    state.activeStudentIndex = parseInt(btn.getAttribute('data-si'), 10);
    renderStudentList();
    renderSkillsEditor();
  });

  els.skillsEditor.addEventListener('change', function (e) {
    var stu = state.students[state.activeStudentIndex];
    if (!stu) return;
    if (e.target.matches('select[data-rating-col]')) {
      var col = e.target.getAttribute('data-rating-col');
      var val = e.target.value;
      if (val === '') delete stu.ratings[col];
      else stu.ratings[col] = Number(val);
    }
  });

  els.skillsEditor.addEventListener('input', function (e) {
    if (e.target.id === 'erf-comment-field') {
      var stu = state.students[state.activeStudentIndex];
      if (stu) stu.comment = e.target.value;
    }
  });

  function flushComment() {
    var field = document.getElementById('erf-comment-field');
    var stu = state.students[state.activeStudentIndex];
    if (field && stu) stu.comment = field.value;
  }

  if (els.presets) {
    els.presets.addEventListener('click', function (e) {
      var chip = e.target.closest('[data-comment]');
      if (!chip) return;
      flushComment();
      var stu = state.students[state.activeStudentIndex];
      if (!stu) return;
      stu.comment = chip.getAttribute('data-comment') || '';
      renderSkillsEditor();
    });
  }

  els.toFinish.addEventListener('click', function () {
    flushComment();
    var filled = countFilledStudents();
    els.finishSummary.textContent =
      filled + ' students with scores · mode: ' +
      (state.mode === 'parts' ? 'Exam + CA1–CA3'
        : state.mode === 'ca_total' ? 'Exam + CA total'
          : 'Exam only (out of 100)') +
      ' · ratings/comments included where entered';
    els.splitPreview.textContent = clientPreviewSplits();
    goToStep(4);
  });

  els.build.addEventListener('click', function () {
    flushComment();
    var fd = new FormData();
    fd.append('session', state.session || '');
    fd.append('payload', JSON.stringify(buildPayload()));
    setLoading(true, 'Building Excel file…');
    els.build.disabled = true;
    postForm('educare_filler_build_xlsx', fd)
      .then(function (json) {
        setLoading(false);
        els.build.disabled = false;
        if (!json || !json.success) {
          showAlert((json && json.data && json.data.message) || 'Could not build the file.');
          return;
        }
        var fromParts = json.data.subjects_from_parts || 0;
        var fromTotals = json.data.subjects_from_totals || 0;
        var fromCaTotal = json.data.subjects_from_ca_total || 0;
        showAlert(
          'Built successfully — ' + (json.data.subjects_filled || 0) +
          ' subjects filled (' + fromParts + ' CA1–CA3 + Exam, ' + fromCaTotal +
          ' CA total + Exam, ' + fromTotals + ' exam-only auto-split). Downloading…',
          true
        );
        if (json.data.download_url) {
          window.location.href = json.data.download_url;
        }
      })
      .catch(function () {
        setLoading(false);
        els.build.disabled = false;
        showAlert('Network error while building the file.');
      });
  });

  /* ---------------------------------------------------------------- AI OCR */

  var OCR = window.EducareFillerOCR;
  var scan = { settings: null, queue: null, review: [], view: 'queue', mode: null };
  var $ = function (id) { return document.getElementById(id); };
  var sEls = {
    btn: $('erf-scan-btn'),
    settingsBtn: $('erf-ocr-settings-btn'),
    modal: $('erf-scan-modal'),
    close: $('erf-scan-close'),
    viewQueue: $('erf-scan-view-queue'),
    viewReview: $('erf-scan-view-review'),
    modeBanner: $('erf-scan-mode-banner'),
    engineNote: $('erf-scan-engine-note'),
    drop: $('erf-scan-drop'),
    files: $('erf-scan-files'),
    queue: $('erf-scan-queue'),
    cancel: $('erf-scan-cancel'),
    clear: $('erf-scan-clear'),
    back: $('erf-review-back'),
    review: $('erf-scan-review'),
    apply: $('erf-review-apply'),
    reviewSummary: $('erf-review-summary'),
    reviewStatus: $('erf-review-status'),
    reviewBody: $('erf-review-body'),
    sModal: $('erf-ocr-settings'),
    sClose: $('erf-ocr-settings-close'),
    sEnabled: $('erf-ocr-enabled'),
    sKey: $('erf-ocr-key'),
    sKeyStatus: $('erf-ocr-key-status'),
    sModel: $('erf-ocr-model'),
    sMsg: $('erf-ocr-settings-msg'),
    sClearKey: $('erf-ocr-clear-key'),
    sTest: $('erf-ocr-test'),
    sSave: $('erf-ocr-save')
  };

  function geminiReady() {
    return !!(scan.settings && scan.settings.enabled && scan.settings.key_set);
  }

  function loadOcrSettings() {
    var fd = new FormData();
    fd.append('op', 'get');
    return postForm('educare_filler_ocr_settings', fd).then(function (json) {
      if (json && json.success) scan.settings = json.data;
      return scan.settings;
    }).catch(function () { return scan.settings; });
  }

  function scanMode() {
    return scan.mode || state.mode || 'totals';
  }

  function modeLabel(mode) {
    var lim = scoreLimits();
    if (mode === 'parts') return 'Exam + CA1–CA3 (each CA max ' + lim.max_test + ', Exam max ' + lim.max_exam + ')';
    if (mode === 'ca_total') return 'Exam + CA total (CA max ' + lim.ca_total_max + ', Exam max ' + lim.max_exam + ')';
    return 'Exam only — one total out of ' + lim.total_max + ' per subject';
  }

  function modeExpects(mode) {
    if (mode === 'parts') {
      return 'AI will look for CA1–CA3 and Exam columns per subject (same layout as the grid).';
    }
    if (mode === 'ca_total') {
      return 'AI will look for الاختبار/CA total and الامتحان/Exam columns per subject.';
    }
    return 'AI will look for one overall mark per subject (out of ' + scoreLimits().total_max +
      '). If the sheet has separate CA + Exam, it will add them into that total.';
  }

  function updateScanModeBanner() {
    if (!sEls.modeBanner) return;
    var mode = scanMode();
    sEls.modeBanner.innerHTML = '<strong>Entry mode:</strong> ' + escapeHtml(modeLabel(mode)) +
      '<br><span class="erf-hint" style="margin:4px 0 0;display:block">' + escapeHtml(modeExpects(mode)) +
      ' Change the mode on the Totals step before scanning if this does not match your marksheet.</span>';
  }

  function ocrHints() {
    var lim = scoreLimits();
    return {
      mode: scanMode(),
      limits: {
        max_test: lim.max_test,
        max_exam: lim.max_exam,
        ca_total_max: lim.ca_total_max,
        total_max: lim.total_max,
        test_count: lim.test_count
      },
      subjects: state.subjects.map(function (s) { return s.label || s.key; }),
      students: state.students.map(function (s) { return s.name; })
    };
  }

  function ensureQueue() {
    if (scan.queue) return scan.queue;
    scan.queue = OCR.createQueue({
      geminiReady: geminiReady,
      gemini: function (blob, name) {
        var fd = new FormData();
        fd.append('image', blob, name || 'marksheet.jpg');
        fd.append('hints', JSON.stringify(ocrHints()));
        return postForm('educare_filler_ocr_extract', fd);
      },
      onChange: renderQueue,
      onIdle: renderQueue
    });
    return scan.queue;
  }

  function updateEngineNote() {
    if (!sEls.engineNote) return;
    if (geminiReady()) {
      sEls.engineNote.textContent = 'Gemini (' + scan.settings.model + ') will read your photos, with on-device reading as backup.';
    } else {
      sEls.engineNote.textContent = 'Gemini is not set up, so photos will be read on this device (private, but weaker on handwriting). Use the gear button to add a free Gemini key.';
    }
  }

  function showScanView(view) {
    scan.view = view;
    sEls.viewQueue.hidden = view !== 'queue';
    sEls.viewReview.hidden = view !== 'review';
    updateScanModeBanner();
    renderQueue();
  }

  function openScan() {
    if (!state.students.length) {
      showAlert('Load a template first.');
      return;
    }
    // Lock to the Totals-step mode so extract / map / apply stay in correspondence.
    scan.mode = state.mode;
    ensureQueue();
    sEls.modal.hidden = false;
    showScanView('queue');
    loadOcrSettings().then(updateEngineNote);
    updateEngineNote();
    updateScanModeBanner();
  }

  function closeScan() {
    sEls.modal.hidden = true;
  }

  function statusLabel(item) {
    var map = { queued: 'Queued', reading: 'Reading', waiting: 'Waiting', done: 'Done', failed: 'Failed', cancelled: 'Stopped' };
    return map[item.status] || item.status;
  }

  function renderQueue() {
    if (!scan.queue || !sEls.queue) return;
    var items = scan.queue.items;
    var running = scan.queue.isRunning();
    var anyDone = items.some(function (it) { return it.status === 'done'; });

    sEls.queue.innerHTML = items.map(function (it) {
      var engine = it.engine ? '<span class="erf-tag erf-tag-' + it.engine + '">' + (it.engine === 'gemini' ? 'Gemini' : 'On device') + '</span>' : '';
      var pct = it.status === 'reading' && it.engine === 'tesseract' && it.progress
        ? ' (' + Math.round(it.progress * 100) + '%)' : '';
      var actions = '';
      if (it.status === 'failed' || it.status === 'cancelled') {
        actions += '<button type="button" class="erf-btn erf-btn-sm" data-q="retry" data-id="' + it.id + '">Retry</button>';
      }
      if (it.status !== 'reading' && it.status !== 'waiting') {
        actions += '<button type="button" class="erf-btn erf-btn-sm" data-q="remove" data-id="' + it.id + '">Remove</button>';
      }
      return '<li class="erf-queue-item is-' + it.status + '">' +
        '<img src="' + escapeAttr(it.url || '') + '" alt="">' +
        '<div class="erf-queue-main"><strong>' + escapeHtml(it.name) + '</strong>' +
        '<span class="erf-queue-msg">' + escapeHtml(it.message || '') + pct + '</span></div>' +
        '<div class="erf-queue-side">' + engine +
        '<span class="erf-status erf-status-' + it.status + '">' + statusLabel(it) + '</span>' + actions + '</div></li>';
    }).join('');

    var inQueue = scan.view === 'queue';
    sEls.cancel.hidden = !(inQueue && running);
    sEls.clear.hidden = !(inQueue && items.length && !running);
    sEls.review.hidden = !(inQueue && anyDone && !running);
    sEls.back.hidden = scan.view !== 'review';
    sEls.apply.hidden = scan.view !== 'review';
  }

  function addScanFiles(fileList) {
    var files = Array.prototype.filter.call(fileList || [], function (f) {
      return /^image\/(jpeg|png|webp)$/.test(f.type);
    });
    if (!files.length) {
      showAlert('Please choose JPG, PNG or WebP images.');
      return;
    }
    var q = ensureQueue();
    var added = q.add(files);
    added.forEach(function (it) { it.url = URL.createObjectURL(it.file); });
    renderQueue();
    var start = function () { q.start(); renderQueue(); };
    if (scan.settings) start(); else loadOcrSettings().then(function () { updateEngineNote(); start(); });
  }

  function resetScan() {
    if (scan.queue) {
      scan.queue.cancel();
      scan.queue.items.forEach(function (it) { if (it.url) URL.revokeObjectURL(it.url); });
      scan.queue.items.length = 0;
    }
    scan.review = [];
    renderQueue();
  }

  /* --- review ------------------------------------------------------------ */

  function targetMaxFor(target) {
    if (!target) return null;
    if (target.max != null) return Math.max(1, parseInt(target.max, 10) || 1);
    var sub = state.subjects.find(function (s) { return s.key === target.subjectKey; });
    var lim = scoreLimits();
    if (target.field === 'total') return lim.total_max;
    if (target.field === 'ca') return caTotalMax(sub);
    if (target.field === 'exam') return examMaxFor(sub);
    var col = sub && sub.columns && sub.columns[target.part];
    return partMaxFor(sub, col, target.part);
  }

  function setReviewStatus(message, kind) {
    if (!sEls.reviewStatus) return;
    sEls.reviewStatus.hidden = !message;
    sEls.reviewStatus.textContent = message || '';
    sEls.reviewStatus.classList.toggle('is-error', kind === 'error');
    sEls.reviewStatus.classList.toggle('is-ok', kind === 'ok');
  }

  function buildReview() {
    var lim = scoreLimits();
    var mode = scanMode();
    scan.mode = mode;
    var targets = OCR.buildTargets(mode, state.subjects, lim);
    var byId = {};
    targets.forEach(function (t) { byId[t.id] = t; });
    scan.targets = targets;
    scan.targetsById = byId;

    scan.review = scan.queue.items.filter(function (it) {
      return it.status === 'done' && it.result;
    }).map(function (it) {
      var res = it.result;
      var rows = (res.rows || []).map(function (r) {
        return { number: r.number, name: r.name || '', values: (r.values || []).slice() };
      });
      var matches = OCR.matchStudents(rows, state.students);
      return {
        item: it,
        notes: res.notes || '',
        columns: (res.columns || []).slice(),
        mapping: OCR.autoMapColumns(res.columns || [], mode, state.subjects, lim, rows),
        rows: rows.map(function (r, i) {
          return {
            number: r.number,
            name: r.name,
            values: r.values,
            student: matches[i].studentIndex,
            confidence: matches[i].confidence,
            use: matches[i].studentIndex >= 0
          };
        })
      };
    });
  }

  function reviewDuplicates() {
    var counts = {};
    scan.review.forEach(function (img) {
      img.rows.forEach(function (r) {
        if (r.use && r.student >= 0) counts[r.student] = (counts[r.student] || 0) + 1;
      });
    });
    return counts;
  }

  function renderReview() {
    var dups = reviewDuplicates();
    var totalRows = 0;
    var sure = 0;
    var html = '';

    scan.review.forEach(function (img, ii) {
      var targetOpts = function (selected) {
        var o = '<option value="">— ignore —</option>';
        scan.targets.forEach(function (t) {
          o += '<option value="' + escapeAttr(t.id) + '"' + (t.id === selected ? ' selected' : '') + '>' + escapeHtml(t.label) + '</option>';
        });
        return o;
      };

      html += '<section class="erf-review-img"><div class="erf-review-head">' +
        '<img src="' + escapeAttr(img.item.url || '') + '" alt="">' +
        '<div><strong>' + escapeHtml(img.item.name) + '</strong> ' +
        '<span class="erf-tag erf-tag-' + img.item.engine + '">' + (img.item.engine === 'gemini' ? 'Gemini' : 'On device') + '</span>' +
        (img.notes ? '<p class="erf-hint">' + escapeHtml(img.notes) + '</p>' : '') +
        '</div></div>' +
        '<div class="erf-table-scroll"><table class="erf-review-table"><thead><tr>' +
        '<th>Use</th><th>Scanned</th><th>Student</th>';

      img.columns.forEach(function (c, ci) {
        var mapped = scan.targetsById[img.mapping[ci]];
        var maxHint = mapped && mapped.max != null ? '<div class="erf-colmax">max ' + mapped.max + '</div>' : '';
        html += '<th><div class="erf-colhead">' + escapeHtml(c || ('Column ' + (ci + 1))) + '</div>' +
          maxHint +
          '<select data-rv="map" data-img="' + ii + '" data-col="' + ci + '">' + targetOpts(img.mapping[ci]) + '</select></th>';
      });
      html += '</tr></thead><tbody>';

      img.rows.forEach(function (r, ri) {
        totalRows++;
        if (r.use && r.confidence === 'high') sure++;
        var isDup = r.use && r.student >= 0 && dups[r.student] > 1;
        var studentOpts = '<option value="-1">— skip —</option>' + state.students.map(function (s, si) {
          return '<option value="' + si + '"' + (si === r.student ? ' selected' : '') + '>' + (si + 1) + '. ' + escapeHtml(s.name) + '</option>';
        }).join('');
        html += '<tr class="erf-conf-' + r.confidence + (r.use ? '' : ' is-skipped') + '">' +
          '<td><input type="checkbox" data-rv="use" data-img="' + ii + '" data-row="' + ri + '"' + (r.use ? ' checked' : '') + '></td>' +
          '<td class="erf-scanned">' + (r.number != null ? '<span class="erf-sn">' + r.number + '.</span>' : '') + escapeHtml(r.name || '—') + '</td>' +
          '<td><select data-rv="student" data-img="' + ii + '" data-row="' + ri + '">' + studentOpts + '</select>' +
          '<span class="erf-badge erf-badge-' + r.confidence + '">' + r.confidence + '</span>' +
          (isDup ? '<span class="erf-badge erf-badge-dup" title="This student appears more than once; the last row wins">duplicate</span>' : '') +
          '</td>';
        img.columns.forEach(function (c, ci) {
          var v = r.values[ci];
          var target = scan.targetsById[img.mapping[ci]];
          var max = targetMaxFor(target);
          var bad = target && v != null && v !== '' && (Number(v) < 0 || (max != null && Number(v) > max));
          html += '<td><input type="number" step="any" min="0" data-rv="val" data-img="' + ii + '" data-row="' + ri + '" data-col="' + ci + '"' +
            (bad ? ' class="is-invalid"' : '') + (target ? '' : ' disabled') +
            ' value="' + (v == null ? '' : escapeAttr(v)) + '"></td>';
        });
        html += '</tr>';
      });
      html += '</tbody></table></div></section>';
    });

    sEls.reviewBody.innerHTML = html || '<p class="erf-empty">Nothing to review yet.</p>';
    sEls.reviewSummary.textContent = modeLabel(scanMode()) + ' · ' + totalRows + ' rows from ' +
      scan.review.length + ' image(s) · ' + sure +
      ' matched confidently. Check mappings against the grid columns for this mode, then apply.';
    updateScanModeBanner();
  }

  function openReview() {
    buildReview();
    setReviewStatus('');
    renderReview();
    showScanView('review');
  }

  function applyReview() {
    // Apply is only valid after Review — rebuild if the user somehow clicks early.
    if (scan.view !== 'review' || !scan.review.length) {
      if (scan.queue && scan.queue.items.some(function (it) { return it.status === 'done'; })) {
        openReview();
        setReviewStatus('Check the mappings below, then click Apply to grid again.', 'error');
        return;
      }
      setReviewStatus('Scan at least one marksheet, then open Review results first.', 'error');
      showAlert('Scan at least one marksheet, then open Review results first.');
      return;
    }

    if (sEls.apply) {
      sEls.apply.disabled = true;
      sEls.apply.textContent = 'Applying…';
    }
    setReviewStatus('Applying scores to the grid…');

    var written = 0;
    var touched = {};
    var usedRows = 0;
    var mappedCols = 0;
    var skippedOverMax = 0;
    var mode = scanMode();
    // Keep page mode aligned with what was scanned/mapped.
    if (state.mode !== mode) setMode(mode, false);

    scan.review.forEach(function (img) {
      img.mapping.forEach(function (id) { if (id) mappedCols++; });
      img.rows.forEach(function (r) {
        if (!r.use || r.student < 0) return;
        usedRows++;
        var stu = state.students[r.student];
        if (!stu) return;
        // totals mode: if several scanned columns map to the same subject total, sum them (CA+Exam sheet).
        var totalAcc = {};
        img.columns.forEach(function (c, ci) {
          var target = scan.targetsById[img.mapping[ci]];
          var v = r.values[ci];
          if (!target || v == null || v === '' || isNaN(Number(v))) return;
          var sub = state.subjects.find(function (s) { return s.key === target.subjectKey; });
          if (!sub) return;
          var num = Number(v);
          var max = targetMaxFor(target);
          if (max != null && num > max) skippedOverMax++;
          var val = String(Math.round(num));

          if (mode === 'totals' || target.field === 'total') {
            if (!totalAcc[sub.key]) totalAcc[sub.key] = 0;
            totalAcc[sub.key] += Math.round(num);
            written++;
            touched[r.student] = true;
            return;
          }
          if (mode === 'ca_total') {
            if (target.field === 'ca' || target.field === 'exam') {
              ensureCaPair(stu, sub)[target.field === 'ca' ? 0 : 1] = val;
              written++;
              touched[r.student] = true;
            }
            return;
          }
          if (mode === 'parts') {
            if (!stu.scores[sub.key]) stu.scores[sub.key] = emptyPartsForSubject(sub);
            var partIdx = target.part;
            if (target.field === 'exam') {
              partIdx = (sub.columns || []).findIndex(function (col) { return col.kind === 'exam'; });
              if (partIdx < 0) partIdx = target.part;
            }
            stu.scores[sub.key][partIdx] = val;
            written++;
            touched[r.student] = true;
          }
        });
        Object.keys(totalAcc).forEach(function (k) {
          var tMax = scoreLimits().total_max;
          var sum = totalAcc[k];
          if (sum > tMax) skippedOverMax++;
          stu.totals[k] = String(Math.min(tMax, Math.max(0, sum)));
        });
      });
    });

    if (sEls.apply) {
      sEls.apply.disabled = false;
      sEls.apply.textContent = 'Apply to grid';
    }

    if (!written) {
      var why = !usedRows
        ? 'No rows are ticked (or no student matched). Tick Use and pick a student.'
        : !mappedCols
          ? 'No columns are mapped. Use each column dropdown to pick a subject field.'
          : 'Mapped cells had no numeric values to write.';
      setReviewStatus('Nothing was applied — ' + why, 'error');
      showAlert('Nothing was applied — ' + why);
      return;
    }

    setReviewStatus('Applied ' + written + ' scores…', 'ok');
    closeScan();
    renderScoresGrid();
    validateScores().forEach(function (b) { markInvalid(b.si, b.subject, b.part); });
    var note = skippedOverMax
      ? ' ' + skippedOverMax + ' value(s) are above the Card Settings max and are highlighted — please correct them.'
      : ' Please double-check them against the marksheet.';
    showAlert('Applied ' + written + ' scores for ' + Object.keys(touched).length + ' students.' + note, true);
  }

  /* --- scan / review events --------------------------------------------- */

  if (sEls.btn) {
    sEls.btn.addEventListener('click', openScan);
    sEls.close.addEventListener('click', closeScan);
    sEls.modal.addEventListener('mousedown', function (e) { if (e.target === sEls.modal) closeScan(); });
    sEls.drop.addEventListener('dragover', function (e) { e.preventDefault(); sEls.drop.classList.add('is-drag'); });
    sEls.drop.addEventListener('dragleave', function () { sEls.drop.classList.remove('is-drag'); });
    sEls.drop.addEventListener('drop', function (e) {
      e.preventDefault();
      sEls.drop.classList.remove('is-drag');
      addScanFiles(e.dataTransfer.files);
    });
    sEls.files.addEventListener('change', function () {
      addScanFiles(sEls.files.files);
      sEls.files.value = '';
    });
    sEls.cancel.addEventListener('click', function () { if (scan.queue) scan.queue.cancel(); });
    sEls.clear.addEventListener('click', resetScan);
    sEls.review.addEventListener('click', openReview);
    sEls.back.addEventListener('click', function () { showScanView('queue'); });
    sEls.apply.addEventListener('click', applyReview);

    sEls.queue.addEventListener('click', function (e) {
      var btn = e.target.closest('button[data-q]');
      if (!btn || !scan.queue) return;
      var id = parseInt(btn.getAttribute('data-id'), 10);
      var item = scan.queue.items.find(function (it) { return it.id === id; });
      if (!item) return;
      if (btn.getAttribute('data-q') === 'retry') {
        scan.queue.resetGemini();
        scan.queue.retry(item);
      } else {
        if (item.url) URL.revokeObjectURL(item.url);
        scan.queue.remove(item);
        renderQueue();
      }
    });

    sEls.reviewBody.addEventListener('change', function (e) {
      var t = e.target;
      var kind = t.getAttribute('data-rv');
      if (!kind) return;
      var img = scan.review[parseInt(t.getAttribute('data-img'), 10)];
      if (!img) return;
      var row = img.rows[parseInt(t.getAttribute('data-row'), 10)];

      if (kind === 'map') {
        var ci = parseInt(t.getAttribute('data-col'), 10);
        var id = t.value;
        if (id) img.mapping.forEach(function (m, i) { if (i !== ci && m === id) img.mapping[i] = ''; });
        img.mapping[ci] = id;
        renderReview();
      } else if (kind === 'use') {
        row.use = t.checked;
        renderReview();
      } else if (kind === 'student') {
        row.student = parseInt(t.value, 10);
        row.use = row.student >= 0;
        row.confidence = row.student >= 0 ? 'high' : 'low';
        renderReview();
      }
    });

    sEls.reviewBody.addEventListener('input', function (e) {
      var t = e.target;
      if (t.getAttribute('data-rv') !== 'val') return;
      var img = scan.review[parseInt(t.getAttribute('data-img'), 10)];
      var row = img && img.rows[parseInt(t.getAttribute('data-row'), 10)];
      if (!row) return;
      var ci = parseInt(t.getAttribute('data-col'), 10);
      row.values[ci] = t.value === '' ? null : Number(t.value);
      var max = targetMaxFor(scan.targetsById[img.mapping[ci]]);
      t.classList.toggle('is-invalid', t.value !== '' && (Number(t.value) < 0 || (max != null && Number(t.value) > max)));
    });
  }

  /* --- settings ----------------------------------------------------------- */

  function settingsMsg(text, ok) {
    sEls.sMsg.hidden = !text;
    sEls.sMsg.textContent = text || '';
    sEls.sMsg.classList.toggle('is-ok', !!ok);
  }

  function fillSettings() {
    var s = scan.settings || { enabled: false, model: '', key_set: false, can_edit: false };
    sEls.sEnabled.checked = !!s.enabled;
    sEls.sModel.value = s.model || '';
    sEls.sKey.value = '';
    sEls.sKeyStatus.textContent = s.key_set ? 'A key is saved (' + s.key_hint + '). Leave blank to keep it.' : 'No key saved yet.';
    var canEdit = !!s.can_edit;
    [sEls.sEnabled, sEls.sKey, sEls.sModel, sEls.sClearKey, sEls.sTest, sEls.sSave].forEach(function (el) {
      el.disabled = !canEdit;
    });
    if (!canEdit) settingsMsg('Only an administrator can change these settings.');
  }

  function openSettings() {
    settingsMsg('');
    sEls.sModal.hidden = false;
    loadOcrSettings().then(fillSettings);
    fillSettings();
  }

  function settingsRequest(op, extra) {
    var fd = new FormData();
    fd.append('op', op);
    fd.append('enabled', sEls.sEnabled.checked ? '1' : '0');
    fd.append('model', sEls.sModel.value.trim());
    if (sEls.sKey.value.trim() !== '') fd.append('api_key', sEls.sKey.value.trim());
    Object.keys(extra || {}).forEach(function (k) { fd.append(k, extra[k]); });
    return postForm('educare_filler_ocr_settings', fd);
  }

  if (sEls.settingsBtn) {
    sEls.settingsBtn.addEventListener('click', openSettings);
    sEls.sClose.addEventListener('click', function () { sEls.sModal.hidden = true; });
    sEls.sModal.addEventListener('mousedown', function (e) { if (e.target === sEls.sModal) sEls.sModal.hidden = true; });

    sEls.sSave.addEventListener('click', function () {
      settingsMsg('Saving…');
      settingsRequest('save').then(function (json) {
        if (!json || !json.success) { settingsMsg((json && json.data && json.data.message) || 'Could not save.'); return; }
        scan.settings = json.data;
        if (scan.queue) scan.queue.resetGemini();
        fillSettings();
        updateEngineNote();
        settingsMsg('Saved.', true);
      }).catch(function () { settingsMsg('Network error.'); });
    });

    sEls.sTest.addEventListener('click', function () {
      settingsMsg('Testing…');
      settingsRequest('test').then(function (json) {
        if (json && json.success) settingsMsg(json.data.message, true);
        else settingsMsg((json && json.data && json.data.message) || 'Test failed.');
      }).catch(function () { settingsMsg('Network error.'); });
    });

    sEls.sClearKey.addEventListener('click', function () {
      settingsRequest('save', { clear_key: '1' }).then(function (json) {
        if (json && json.success) {
          scan.settings = json.data;
          fillSettings();
          updateEngineNote();
          settingsMsg('Key removed.', true);
        }
      });
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (els.skillsModal && !els.skillsModal.hidden) closeSkillsModal();
    else if (sEls.sModal && !sEls.sModal.hidden) sEls.sModal.hidden = true;
    else if (sEls.modal && !sEls.modal.hidden) closeScan();
  });

  els.restart.addEventListener('click', function () {
    resetScan();
    if (state.photoUrl) URL.revokeObjectURL(state.photoUrl);
    state = {
      step: 1,
      session: null,
      source: '',
      subjects: [],
      students: [],
      ratings: [],
      activeStudentIndex: 0,
      photoUrl: null,
      mode: 'totals'
    };
    els.file.value = '';
    els.photo.value = '';
    els.photoPane.hidden = true;
    els.clearPhoto.hidden = true;
    els.workbench.classList.remove('has-photo');
    setMode('totals', false);
    goToStep(1);
  });

  root.querySelectorAll('[data-goto]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      flushComment();
      goToStep(parseInt(btn.getAttribute('data-goto'), 10));
    });
  });
})();
