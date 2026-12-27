/* CSP-safe independent Father/Mother national ID lookup for birth-certificate-first-issue. */
(function () {
  'use strict';

  function init() {
    // Birth notification gate & inline simulation creator
    var gate = document.querySelector('[data-bc-report-gate]');
    if (gate) {
      var existingBox = gate.querySelector('[data-bc-report-existing]');
      var creatorBox = gate.querySelector('[data-bc-report-creator]');
      var choices = gate.querySelectorAll('[data-bc-report-choice]');
      var genBtn = gate.querySelector('[data-bc-report-generate]');
      var applyBtn = gate.querySelector('[data-bc-report-apply]');
      var printBtn = gate.querySelector('[data-bc-report-print]');
      var errEl = gate.querySelector('[data-bc-report-error]');
      var preview = gate.querySelector('[data-bc-report-preview]');
      var lastReport = null;

      var syncChoice = function (val) {
        if (existingBox) existingBox.hidden = (val !== 'yes');
        if (creatorBox) creatorBox.hidden = (val !== 'no');
      };

      choices.forEach(function (radio) {
        radio.addEventListener('change', function () { syncChoice(radio.value); });
      });

      if (genBtn) {
        genBtn.addEventListener('click', function () {
          errEl.hidden = true;
          var name = (document.getElementById('bc-rep-child-name').value || '').trim();
          var gender = document.getElementById('bc-rep-child-gender').value || 'ذكر';
          var bDate = (document.getElementById('bc-rep-birth-date').value || '').trim();
          var bPlace = (document.getElementById('bc-rep-birth-place').value || '').trim();
          var hospital = (document.getElementById('bc-rep-hospital').value || '').trim();

          if (!name || !bDate || !bPlace) {
            errEl.textContent = 'أدخل اسم المولود وتاريخ الميلاد ومكان الميلاد لإصدار البلاغ.';
            errEl.hidden = false;
            return;
          }

          var now = new Date();
          var y = now.getFullYear();
          var rand = Math.floor(100000 + Math.random() * 900000);
          var num = 'BN-' + y + '-' + rand;
          var issuedAt = y + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');

          lastReport = { number: num, issued_at: issuedAt, child_name: name, child_gender: gender, birth_date: bDate, birth_place: bPlace, hospital: hospital };

          var setP = function (k, v) {
            var el = preview.querySelector('[data-bc-rp="' + k + '"]');
            if (el) el.textContent = v || '—';
          };
          setP('number', num);
          setP('issued_at', issuedAt);
          setP('child_name', name);
          setP('child_gender', gender);
          setP('birth_date', bDate);
          setP('birth_place', bPlace);
          setP('hospital', hospital || 'غير محدد');
          preview.hidden = false;
        });
      }

      if (applyBtn) {
        applyBtn.addEventListener('click', function () {
          if (!lastReport) return;
          var setVal = function (id, val) {
            var el = document.getElementById(id);
            if (el && val) el.value = val;
          };
          setVal('request-child_name', lastReport.child_name);
          setVal('request-child_gender', lastReport.child_gender);
          setVal('request-birth_date', lastReport.birth_date);
          setVal('request-birth_place', lastReport.birth_place);
          setVal('request-birth_record_number', lastReport.number);
          setVal('request-hospital_name', lastReport.hospital);
          applyBtn.textContent = 'تمت تعبئة الحقول ✓';
        });
      }

      if (printBtn) {
        printBtn.addEventListener('click', function () { window.print(); });
      }
    }

    var root = document.querySelector('[data-bc-parent-lookup-root]');
    if (!root) return;

    var endpoint = root.getAttribute('data-lookup-url');
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';

    ['father', 'mother'].forEach(function (role) {
      var idInput = document.getElementById('request-' + role + '_national_id');
      var nameInput = document.getElementById('request-' + role + '_name');
      var btn = document.querySelector('[data-bc-verify="' + role + '"]');
      var errorEl = document.querySelector('[data-bc-error="' + role + '"]');
      var card = document.querySelector('[data-bc-result="' + role + '"]');
      if (!idInput || !btn) return;

      var clearResult = function () {
        if (card) card.hidden = true;
        if (errorEl) {
          errorEl.hidden = true;
          errorEl.textContent = '';
        }
        if (nameInput) {
          nameInput.value = '';
        }
      };

      idInput.addEventListener('input', clearResult);

      btn.addEventListener('click', function () {
        var nationalId = idInput.value.trim();
        if (errorEl) {
          errorEl.hidden = true;
          errorEl.textContent = '';
        }
        if (!nationalId) {
          if (errorEl) {
            errorEl.textContent = 'أدخل الرقم الوطني أولًا ثم اضغط تحقق.';
            errorEl.hidden = false;
          }
          return;
        }

        btn.disabled = true;
        var originalText = btn.textContent;
        btn.textContent = 'جارٍ التحقق...';

        fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf
          },
          body: JSON.stringify({ role: role, national_id: nationalId })
        })
          .then(function (res) {
            return res.json().then(function (body) {
              return { ok: res.ok, status: res.status, body: body };
            });
          })
          .then(function (res) {
            if (!res.ok || !res.body || !res.body.parent) {
              clearResult();
              var msg = (res.body && res.body.message) ? res.body.message : 'تعذر التحقق من الرقم الوطني.';
              if (res.body && res.body.errors) {
                var firstKey = Object.keys(res.body.errors)[0];
                if (firstKey && res.body.errors[firstKey][0]) {
                  msg = res.body.errors[firstKey][0];
                }
              }
              if (errorEl) {
                errorEl.textContent = msg;
                errorEl.hidden = false;
              }
              return;
            }

            var p = res.body.parent;
            if (nameInput) {
              nameInput.value = p.name || '';
              nameInput.setAttribute('readonly', 'readonly');
            }
            if (card) {
              var set = function (field, val) {
                var el = card.querySelector('[data-bc-field="' + field + '"]');
                if (el) el.textContent = val || 'غير مسجل';
              };
              set('name', p.name);
              set('national_id', p.national_id);
              set('birth_date', p.birth_date);
              set('birth_place', p.birth_place);
              set('nationality', p.nationality);
              card.hidden = false;
            }
          })
          .catch(function () {
            clearResult();
            if (errorEl) {
              errorEl.textContent = 'تعذر الاتصال بالخادم للتحقق من الرقم الوطني. حاول مرة أخرى.';
              errorEl.hidden = false;
            }
          })
          .finally(function () {
            btn.disabled = false;
            btn.textContent = originalText;
          });
      });
    });

    // Witness lookup & selfie upload (Phase 2/3 integration)
    var wRoot = document.querySelector('[data-bc-witness-root]');
    if (wRoot) {
      var wLookupUrl = wRoot.getAttribute('data-witness-lookup-url');
      var wStoreUrl = wRoot.getAttribute('data-witness-store-url');
      var wIdInput = document.getElementById('bc-witness-national-id');
      var wSelfieInput = document.getElementById('bc-witness-selfie');
      var wVerifyBtn = wRoot.querySelector('[data-bc-witness-verify]');
      var wSaveBtn = wRoot.querySelector('[data-bc-witness-save]');
      var wError = wRoot.querySelector('[data-bc-witness-error]');
      var wStatus = wRoot.querySelector('[data-bc-witness-status]');
      var wResult = wRoot.querySelector('[data-bc-witness-result]');
      var verifiedWitness = null;

      var setWitnessError = function (msg) {
        if (!wError) return;
        wError.textContent = msg || '';
        wError.hidden = !msg;
      };
      var setWitnessStatus = function (msg) {
        if (!wStatus) return;
        wStatus.textContent = msg || '';
        wStatus.hidden = !msg;
      };
      var fillWitness = function (w) {
        if (!wResult) return;
        ['name', 'national_id', 'document_type', 'document_number', 'issued_place', 'issued_at'].forEach(function (f) {
          var el = wResult.querySelector('[data-bc-w-field="' + f + '"]');
          if (el) el.textContent = w[f] || 'غير مسجل';
        });
        wResult.hidden = false;
      };
      var firstError = function (body, fallback) {
        if (body && body.errors) {
          var k = Object.keys(body.errors)[0];
          if (k && body.errors[k][0]) return body.errors[k][0];
        }
        return (body && body.message) ? body.message : fallback;
      };

      if (wIdInput) {
        wIdInput.addEventListener('input', function () {
          verifiedWitness = null;
          setWitnessError('');
          setWitnessStatus('');
          if (wResult) wResult.hidden = true;
        });
      }

      if (wVerifyBtn && wIdInput) {
        wVerifyBtn.addEventListener('click', function () {
          var nid = wIdInput.value.trim();
          setWitnessError('');
          setWitnessStatus('');
          if (!nid) {
            setWitnessError('أدخل الرقم الوطني للشاهد أولًا ثم اضغط تحقق.');
            return;
          }
          wVerifyBtn.disabled = true;
          fetch(wLookupUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ national_id: nid })
          })
            .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); })
            .then(function (res) {
              if (!res.ok || !res.body || !res.body.witness) {
                verifiedWitness = null;
                if (wResult) wResult.hidden = true;
                setWitnessError(firstError(res.body, 'تعذر التحقق من الرقم الوطني للشاهد.'));
                return;
              }
              verifiedWitness = res.body.witness;
              fillWitness(verifiedWitness);
              setWitnessStatus('تم التحقق من بيانات الشاهد بنجاح. أرفق صورته الشخصية ثم اضغط «حفظ بيانات الشاهد والصورة».');
            })
            .catch(function () {
              setWitnessError('تعذر الاتصال بالخادم للتحقق من الشاهد.');
            })
            .finally(function () {
              wVerifyBtn.disabled = false;
            });
        });
      }

      if (wSaveBtn && wIdInput && wSelfieInput) {
        wSaveBtn.addEventListener('click', function () {
          setWitnessError('');
          setWitnessStatus('');
          var nid = wIdInput.value.trim();
          if (!nid) {
            setWitnessError('أدخل الرقم الوطني للشاهد وتحقق منه أولًا.');
            return;
          }
          if (!wSelfieInput.files || !wSelfieInput.files[0]) {
            setWitnessError('اختر صورة الشاهد الشخصية (سيلفي) قبل الحفظ.');
            return;
          }
          var fd = new FormData();
          fd.append('position', '1');
          fd.append('national_id', nid);
          if (verifiedWitness) {
            fd.append('name', verifiedWitness.name || '');
            fd.append('document_number', verifiedWitness.document_number || '');
            fd.append('issued_at', verifiedWitness.issued_at || '');
          }
          fd.append('selfie', wSelfieInput.files[0]);

          wSaveBtn.disabled = true;
          fetch(wStoreUrl, {
            method: 'POST',
            headers: {
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrf
            },
            body: fd
          })
            .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); })
            .then(function (res) {
              if (!res.ok || !res.body || !res.body.witness) {
                setWitnessError(firstError(res.body, 'تعذر حفظ بيانات الشاهد وصورته.'));
                return;
              }
              fillWitness(res.body.witness);
              setWitnessStatus('تم حفظ بيانات الشاهد وصورته بنجاح: ' + res.body.witness.name);
            })
            .catch(function () {
              setWitnessError('تعذر الاتصال بالخادم لحفظ بيانات الشاهد.');
            })
            .finally(function () {
              wSaveBtn.disabled = false;
            });
        });
      }
    }

    // Family representative authentication via National ID + Phone
    var repRoot = document.querySelector('[data-bc-rep-root]');
    if (repRoot) {
      var repUrl = repRoot.getAttribute('data-rep-lookup-url');
      var repRole = document.getElementById('bc-rep-role');
      var repNid = document.getElementById('bc-rep-national-id');
      var repPhone = document.getElementById('bc-rep-phone');
      var repBtn = repRoot.querySelector('[data-bc-rep-verify]');
      var repErr = repRoot.querySelector('[data-bc-rep-error]');
      var repOk = repRoot.querySelector('[data-bc-rep-status]');
      if (repBtn && repUrl) {
        repBtn.addEventListener('click', function () {
          repErr.hidden = true;
          repOk.hidden = true;
          var nid = (repNid && repNid.value || '').trim();
          var phone = (repPhone && repPhone.value || '').trim();
          if (!nid || !phone) {
            repErr.textContent = 'أدخل الرقم الوطني ورقم الجوال المسجل للمصادقة.';
            repErr.hidden = false;
            return;
          }
          repBtn.disabled = true;
          fetch(repUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ role: repRole ? repRole.value : 'father', national_id: nid, phone: phone })
          })
            .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); })
            .then(function (res) {
              if (!res.ok || !res.body || !res.body.representative) {
                var msg = (res.body && res.body.message) ? res.body.message : 'تعذرت المصادقة.';
                if (res.body && res.body.errors) {
                  var k = Object.keys(res.body.errors)[0];
                  if (k && res.body.errors[k][0]) msg = res.body.errors[k][0];
                }
                repErr.textContent = msg;
                repErr.hidden = false;
                return;
              }
              var rep = res.body.representative;
              repOk.textContent = 'تمت المصادقة بنجاح: ' + rep.name + ' (بطاقة نشطة ومطابقة رقم الجوال).';
              repOk.hidden = false;
            })
            .catch(function () {
              repErr.textContent = 'تعذر الاتصال بالخادم للمصادقة. حاول مرة أخرى.';
              repErr.hidden = false;
            })
            .finally(function () { repBtn.disabled = false; });
        });
      }
    }

    // Inline birth_notice upload directly inside wizard (no separate attachments page needed)
    var noticeRoot = document.querySelector('[data-bc-notice-root]');
    if (noticeRoot) {
      var uploadUrl = noticeRoot.getAttribute('data-upload-url');
      var fileInput = document.getElementById('bc-birth-notice-file');
      var uploadBtn = noticeRoot.querySelector('[data-bc-notice-upload]');
      var nErr = noticeRoot.querySelector('[data-bc-notice-error]');
      var nOk = noticeRoot.querySelector('[data-bc-notice-status]');
      if (uploadBtn && fileInput && uploadUrl) {
        uploadBtn.addEventListener('click', function () {
          nErr.hidden = true;
          nOk.hidden = true;
          if (!fileInput.files || !fileInput.files[0]) {
            nErr.textContent = 'اختر ملف إشعار أو بلاغ واقعة الميلاد أولًا.';
            nErr.hidden = false;
            return;
          }
          var fd = new FormData();
          fd.append('document_code', 'birth_notice');
          fd.append('file', fileInput.files[0]);
          uploadBtn.disabled = true;
          fetch(uploadUrl, {
            method: 'POST',
            headers: {
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrf
            },
            body: fd
          })
            .then(function (r) {
              if (r.ok || r.redirected) {
                nOk.textContent = 'تم رفع إشعار واقعة الميلاد بنجاح (' + fileInput.files[0].name + ').';
                nOk.hidden = false;
                return;
              }
              return r.json().catch(function () { return {}; }).then(function (b) {
                var msg = (b && b.message) ? b.message : 'تعذر رفع الملف. تأكد أن الصيغة JPG أو PNG والحجم أقل من 5 ميجابايت.';
                if (b && b.errors && b.errors.file && b.errors.file[0]) msg = b.errors.file[0];
                nErr.textContent = msg;
                nErr.hidden = false;
              });
            })
            .catch(function () {
              nErr.textContent = 'تعذر الاتصال بالخادم لرفع الملف.';
              nErr.hidden = false;
            })
            .finally(function () { uploadBtn.disabled = false; });
        });
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
