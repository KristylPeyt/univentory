'use strict';

const helpForm = document.querySelector('.help-question');
const helpTopics = document.querySelector('.help-topics');
const helpLog = document.querySelector('.help-chat-log');
const helpWelcome = helpLog.querySelector('[data-help-welcome]');
const helpInput = helpForm.elements.namedItem('question');
const helpSend = helpForm.querySelector('[data-help-send]');
let helpBusy = false;

function helpMessage(name, text, question = false) {
  const bubble = document.createElement('div');
  bubble.className = question ? 'help-bubble help-bubble-question' : 'help-bubble';
  const label = document.createElement('strong');
  const body = document.createElement('p');
  label.textContent = name;
  body.textContent = text;
  bubble.append(label, body);
  helpLog.append(bubble);
  helpLog.scrollTop = helpLog.scrollHeight;
  return { bubble, label, body };
}

async function sendHelp(question, clear = false) {
  if (helpBusy || (!clear && !question.trim())) return;
  helpBusy = true;
  helpSend.disabled = true;
  const clearButton = helpForm.elements.namedItem('clear');
  clearButton.disabled = true;
  if (!clear) {
    helpMessage('You', question, true);
    helpInput.value = '';
  }
  const reply = helpMessage('Campus Assistant', clear ? 'Clearing conversation...' : 'Looking up your question...');
  try {
    const payload = new URLSearchParams(clear ? { clear: '1' } : { question });
    const response = await window.campusCsrf.post(helpForm.action, payload);
    if (response.redirected || (!response.ok && response.status !== 429)) throw new Error();
    const data = await response.json();
    if (!Array.isArray(data.answer)) throw new Error();
    if (clear && response.ok) {
      helpLog.replaceChildren(helpWelcome);
      helpInput.value = '';
      return;
    }
    reply.label.textContent += data.mode === 'model-assisted' ? ' (model-assisted topic selection)' : ' (local help)';
    const answerText = data.answer.join('\n');
    reply.body.textContent = answerText;
    for (const link of data.links || []) {
      const target = new URL(link.href, window.location.href);
      if (target.origin !== window.location.origin) continue;
      const anchor = document.createElement('a');
      anchor.href = target.href;
      anchor.textContent = link.label;
      reply.bubble.append(anchor);
    }
    if (navigator.clipboard?.writeText && response.ok) {
      const copy = document.createElement('button');
      copy.type = 'button';
      copy.className = 'button help-copy';
      copy.textContent = 'Copy Response';
      copy.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(answerText);
          copy.textContent = 'Copied';
        } catch {
          copy.textContent = 'Copy unavailable';
        }
      });
      reply.bubble.append(copy);
    }
  } catch {
    reply.body.textContent = 'Campus Help could not connect. Try again, or reload the page if your session has expired.';
    if (!clear && !helpInput.value) helpInput.value = question;
  } finally {
    helpBusy = false;
    helpSend.disabled = false;
    clearButton.disabled = false;
    helpLog.scrollTop = helpLog.scrollHeight;
  }
}

if (window.campusCsrf) {
  helpForm.addEventListener('submit', (event) => {
    event.preventDefault();
    sendHelp(helpInput.value, event.submitter?.name === 'clear');
  });
  helpTopics.addEventListener('submit', (event) => {
    if (!event.submitter) return;
    event.preventDefault();
    sendHelp(event.submitter.value);
  });
  helpInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
      event.preventDefault();
      if (!helpBusy) helpForm.requestSubmit(helpSend);
    }
  });
}
