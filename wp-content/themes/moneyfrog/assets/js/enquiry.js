/*
 * Enquiry form: every [data-enquiry] button opens the Book a Free Consultation form
 * (template-parts/enquiry-modal.php) in place and posts the lead to the same endpoint as the
 * form on moneyfrog.in. Without JavaScript the button is a plain link to that form on the site.
 */
(function () {
  'use strict';

  var FALLBACK_PHONE = '+91 90049 32221';
  var modal = document.getElementById('enquiry');
  var form = document.getElementById('enquiry-form');
  if (!modal || !form) { return; }

  var box = modal.querySelector('.enq__box');
  var statusEl = form.querySelector('[data-enquiry-status]');
  var submitBtn = form.querySelector('button[type="submit"]');
  var FOCUSABLE = 'a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled])';
  var lastTrigger = null;
  var hideTimer = null;
  var closeTimer = null;

  function setStatus(type, msg) {
    statusEl.className = 'enq__status' + (type ? ' is-' + type : '');
    statusEl.textContent = msg;
  }

  function open(trigger) {
    clearTimeout(hideTimer);
    clearTimeout(closeTimer);
    setStatus('', '');
    lastTrigger = trigger || null;
    modal.hidden = false;
    void modal.offsetWidth; // let the opacity transition run
    modal.classList.add('is-open');
    document.body.classList.add('is-locked');
    var first = form.querySelector('input:not([type="hidden"])');
    if (first) { first.focus(); }
  }

  function close() {
    modal.classList.remove('is-open');
    document.body.classList.remove('is-locked');
    clearTimeout(closeTimer);
    hideTimer = setTimeout(function () { modal.hidden = true; }, 250);
    if (lastTrigger) { lastTrigger.focus(); }
  }

  function trapFocus(e) {
    var items = Array.prototype.filter.call(box.querySelectorAll(FOCUSABLE), function (el) { return el.offsetParent !== null; });
    if (!items.length) { return; }
    var first = items[0];
    var last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest ? e.target.closest('[data-enquiry]') : null;
    if (!trigger) { return; }
    e.preventDefault();
    open(trigger);
  });
  Array.prototype.forEach.call(modal.querySelectorAll('[data-enquiry-close]'), function (el) {
    el.addEventListener('click', close);
  });
  modal.addEventListener('click', function (e) { if (e.target === modal) { close(); } });
  document.addEventListener('keydown', function (e) {
    if (modal.hidden) { return; }
    if (e.key === 'Escape') { close(); }
    if (e.key === 'Tab') { trapFocus(e); }
  });

  /** The API answers { success, message } or { message, errors: [{ message|msg }] }. */
  function errorMessage(data) {
    var msg = data.message || 'We could not submit your request. Please try again or call ' + FALLBACK_PHONE + '.';
    if (Array.isArray(data.errors) && data.errors.length) {
      var joined = data.errors.map(function (er) { return er.message || er.msg; }).filter(Boolean).join(' ');
      return joined || msg;
    }
    return msg;
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    setStatus('', '');
    if (!form.reportValidity()) { return; }

    var payload = {
      name: form.elements.name.value.trim(),
      phone: form.elements.phone.value.trim(),
      email: form.elements.email.value.trim(),
      source: form.elements.source.value || 'blog',
      page_url: window.location.href.slice(0, 300)
    };
    var label = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting…';

    fetch(form.getAttribute('data-endpoint'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(payload)
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, data: data || {} }; });
    }).then(function (result) {
      if (result.ok && result.data.success) {
        setStatus('success', result.data.message || 'Thank you! We will contact you shortly.');
        form.reset();
        if (window.dataLayer) { window.dataLayer.push({ event: 'enquiry_submit', enquiry_source: 'blog' }); }
        closeTimer = setTimeout(close, 2500);
        return;
      }
      setStatus('error', errorMessage(result.data));
    }).catch(function () {
      setStatus('error', 'Network error. Please try again or call ' + FALLBACK_PHONE + '.');
    }).then(function () {
      submitBtn.disabled = false;
      submitBtn.textContent = label;
    });
  });
})();
