document.addEventListener('DOMContentLoaded', () => {
  const display = document.querySelector('.calculator-wrap .input');
  const modal = document.getElementById('calculator');

  function setDisplay(val) {
    display.value = val;
  }

  function getDisplay() {
    return display.value || '';
  }

  function appendChar(ch) {
    let expr = getDisplay();
    const normalized = normalizeChar(ch);

    // Prevent two operators in a row (except minus for negatives)
    if (isOperator(normalized)) {
      if (expr === '' && normalized !== '-') return;
      if (isOperator(expr.trim().slice(-1))) {
        expr = expr.trim().slice(0, -1);
      }
      expr += ` ${normalized} `;
      setDisplay(expr);
      return;
    }

    // Prevent multiple dots in the same number
    if (normalized === '.') {
      const lastChunk = expr.split(/[\s+\-*/()%]+/).pop();
      if (lastChunk.includes('.')) return;
    }

    setDisplay(expr + normalized);
  }

  function normalizeChar(ch) {
    if (['×', 'x', 'X'].includes(ch)) return '*';
    if (['÷', '/'].includes(ch)) return '/';
    if (['−', '–'].includes(ch)) return '-';
    return ch;
  }

  function isOperator(ch) {
    return ['+', '-', '*', '/', '%'].includes(ch);
  }

  function backspace() {
    let expr = getDisplay();
    if (!expr) return;
    if (expr.endsWith(' ')) expr = expr.slice(0, -3);
    else expr = expr.slice(0, -1);
    setDisplay(expr);
  }

  function clearAll() {
    setDisplay('');
  }

  function convertPercent(expr) {
    return expr.replace(/(\d+(\.\d+)?)%/g, '($1/100)');
  }

  function isSafeExpression(expr) {
    return /^[0-9+\-*/().\s]+$/.test(expr);
  }

  function evaluateExpression() {
    let expr = getDisplay().trim();
    if (!expr) return;

    expr = expr.replace(/[×xX]/g, '*').replace(/[÷]/g, '/');
    expr = convertPercent(expr).replace(/\s+/g, ' ');

    if (!isSafeExpression(expr)) {
      setDisplay('Error');
      return;
    }

    try {
      const result = Function(`"use strict"; return (${expr})`)();
      if (!isFinite(result)) throw new Error('Invalid');
      setDisplay(Number.isInteger(result) ? result : parseFloat(result.toFixed(8)));
    } catch {
      setDisplay('Error');
    }
  }

  // --- BUTTON EVENTS ---
  document.querySelectorAll('.calculator-wrap button').forEach(btn => {
    btn.addEventListener('click', () => {
      const txt = (btn.textContent || '').trim();

      if (btn.classList.contains('btn-number')) appendChar(txt);
      else if (btn.classList.contains('btn-expression')) appendChar(txt);
      else if (btn.classList.contains('btn-clear') && btn.dataset.action === 'back') backspace();
      else if (btn.classList.contains('btn-clear')) clearAll();
      else if (btn.classList.contains('btn-equal')) evaluateExpression();
    });
  });

  // --- KEYBOARD SUPPORT ---
  function handleKey(e) {
    if (/^[0-9+\-*/().%]$/.test(e.key)) {
      appendChar(e.key);
      e.preventDefault();
    } else if (e.key === 'Enter') {
      evaluateExpression();
      e.preventDefault();
    } else if (e.key === 'Backspace' || e.key === 'Delete') {
      backspace();
      e.preventDefault();
    } else if (e.key.toLowerCase() === 'c') {
      clearAll();
      e.preventDefault();
    }
  }

  modal.addEventListener('shown.bs.modal', () => {
    document.addEventListener('keydown', handleKey);
  });
  modal.addEventListener('hidden.bs.modal', () => {
    document.removeEventListener('keydown', handleKey);
  });
});
