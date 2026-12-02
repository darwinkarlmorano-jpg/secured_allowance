window.refreshCaptcha = async function (button) {
  if (!button || button.disabled) return false;

  const scope = button.getAttribute("data-captcha-refresh");
  const captchaBox = button.closest(".captcha-box");
  const artwork = captchaBox && captchaBox.querySelector("[data-captcha-art]");
  const field = button.closest(".captcha-field");
  const status = field && field.querySelector("[data-captcha-status]");
  if (!scope || !artwork) return false;

  const originalText = button.textContent;
  const cacheBuster = `${Date.now()}-${Math.random().toString(36).slice(2)}`;
  const endpoint = `../backend/captcha_action.php?scope=${encodeURIComponent(scope)}&_=${cacheBuster}`;
  button.disabled = true;
  button.textContent = "Loading...";
  if (status) status.textContent = "Requesting a new CAPTCHA...";

  try {
    const response = await fetch(endpoint, {
      credentials: "same-origin",
      cache: "no-store",
      headers: { Accept: "image/svg+xml" },
    });
    const svg = await response.text();
    if (!response.ok || !/<svg[\s>]/i.test(svg)) throw new Error("Invalid CAPTCHA response");

    artwork.innerHTML = svg;
    const captchaInput = field.querySelector('input[name="captcha"]');
    if (captchaInput) {
      captchaInput.value = "";
      captchaInput.focus();
    }
    if (status) status.textContent = "New CAPTCHA loaded.";
  } catch (error) {
    console.error("CAPTCHA refresh failed:", error);
    if (status) status.textContent = "Could not refresh CAPTCHA. Click New CAPTCHA again.";
  } finally {
    button.disabled = false;
    button.textContent = originalText;
  }
  return false;
};

document.addEventListener("DOMContentLoaded", () => {

  document.querySelectorAll("[data-confirm]").forEach((element) => {
    element.addEventListener("click", (event) => {
      if (!window.confirm(element.dataset.confirm)) event.preventDefault();
    });
  });

  document.querySelectorAll("form[data-validate]").forEach((form) => {
    form.addEventListener("submit", (event) => {
      const amount = form.querySelector(
        'input[name="amount"], input[name="budget_amount"]',
      );
      if (amount && Number(amount.value) < 0) {
        event.preventDefault();
        alert("Amount cannot be negative.");
      }
      const password = form.querySelector('input[name="password"]');
      const confirm = form.querySelector('input[name="confirm_password"]');
      if (password && confirm && password.value !== confirm.value) {
        event.preventDefault();
        alert("Passwords do not match.");
      }
    });
  });

  const amountInput = document.querySelector('input[name="amount"]');
  const preview = document.querySelector("#amountPreview");
  const updatePreview = () => {
    if (amountInput && preview) {
      const value = Number(amountInput.value || 0);
      preview.textContent = `₱${value.toLocaleString("en-PH", { minimumFractionDigits: 2 })}`;
    }
  };
  if (amountInput) {
    amountInput.addEventListener("input", updatePreview);
    updatePreview();
  }

  const lockoutForm = document.querySelector("form[data-lockout-seconds]");
  if (lockoutForm) {
    let seconds = Number(lockoutForm.dataset.lockoutSeconds || 0);
    const countdown = document.querySelector("#lockoutSeconds");
    const submitButton = lockoutForm.querySelector("button[type=submit]");
    lockoutForm.querySelectorAll("input, button, select, textarea").forEach((field) => {
      field.disabled = true;
    });
    const tick = () => {
      if (countdown) countdown.textContent = String(Math.max(0, seconds));
      if (submitButton) submitButton.textContent = `Locked — wait ${Math.max(0, seconds)}s`;
      if (seconds <= 0) {
        window.clearInterval(timer);
        window.location.reload();
      }
      seconds -= 1;
    };
    tick();
    const timer = window.setInterval(tick, 1000);
  }
});


  // Client-side idle logout with a visible 10-second warning.
  if (document.querySelector('.app-shell')) {
    const IDLE_LIMIT_MS = 900 * 1000;
    const WARNING_MS = 10 * 1000;
    let warningTimer;
    let logoutTimer;
    let countdownTimer;

    const warning = document.createElement('div');
    warning.setAttribute('role', 'alertdialog');
    warning.setAttribute('aria-live', 'assertive');
    warning.style.cssText = 'display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.45);align-items:center;justify-content:center;padding:20px;font:600 14px/1.5 Arial,sans-serif;';
    warning.innerHTML = '<div style="width:min(100%,430px);padding:28px;border-radius:16px;background:#fff;text-align:center;color:#172554;box-shadow:0 20px 50px rgba(15,23,42,.28);"><div style="font-size:38px;margin-bottom:8px;">!</div><h2 style="margin:0 0 8px;font:700 23px Arial,sans-serif;">Session about to expire</h2><p style="margin:0 0 16px;color:#64748b;font-weight:400;">You have not used the system for a while. For your security, you will be logged out automatically.</p><strong id="idleCountdown" style="display:block;margin-bottom:16px;color:#b45309;font-size:18px;">You will be logged out in 10 seconds.</strong><button type="button" id="staySignedIn" style="border:0;border-radius:8px;padding:11px 18px;background:#2563eb;color:#fff;cursor:pointer;font-weight:700;">Stay signed in</button></div>';
    document.body.appendChild(warning);

    const countdown = warning.querySelector('#idleCountdown');
    const stayButton = warning.querySelector('#staySignedIn');

    const hideWarning = () => {
      warning.style.display = 'none';
      window.clearInterval(countdownTimer);
    };

    const logoutForInactivity = () => {
      window.location.href = 'index.php?timeout=1';
    };

    const showWarning = () => {
      warning.style.display = 'flex';
      let seconds = 10;
      countdown.textContent = `You will be logged out in ${seconds} seconds.`;
      window.clearInterval(countdownTimer);
      countdownTimer = window.setInterval(() => {
        seconds -= 1;
        countdown.textContent = `You will be logged out in ${seconds} second${seconds === 1 ? '' : 's'}.`;
        if (seconds <= 0) window.clearInterval(countdownTimer);
      }, 1000);
    };

    const resetIdleTimer = () => {
      // Cancel the pending logout first, so activity can never be logged out.
      window.clearTimeout(warningTimer);
      window.clearTimeout(logoutTimer);
      window.clearInterval(countdownTimer);
      hideWarning();
      warningTimer = window.setTimeout(showWarning, IDLE_LIMIT_MS - WARNING_MS);
      logoutTimer = window.setTimeout(logoutForInactivity, IDLE_LIMIT_MS);
    };

    const activityHandler = (event) => {
      // Ignore synthetic events generated by the warning itself, but accept all
      // real user activity, including clicking Stay signed in.
      if (event.isTrusted !== false) resetIdleTimer();
    };

    stayButton.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      resetIdleTimer();
    });

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach((eventName) => {
      document.addEventListener(eventName, activityHandler, { capture: true, passive: true });
    });

    resetIdleTimer();
  }



// Show a relevant, replaceable example directly inside each security-answer field.
document.addEventListener("DOMContentLoaded", () => {
  const examples = [
    ["first pet", "Bingo"],
    ["best friend in elementary school", "Alex"],
    ["favorite teacher in high school", "Ms Santos"],
    ["mother’s maiden first name", "Maria"],
    ["street did you live on in grade 1", "Maple Street"],
    ["first song you learned by heart", "Twinkle Twinkle"],
    ["name of your elementary school", "Riverside School"],
    ["dish did you cook for the first time", "Pancakes"],
  ];

  const questionSelects = [...document.querySelectorAll(".security-question-select")];

  const syncQuestionChoices = () => {
    const selectedValues = questionSelects.map((select) => select.value).filter(Boolean);
    questionSelects.forEach((select) => {
      [...select.options].forEach((option) => {
        option.disabled = Boolean(option.value) && option.value !== select.value && selectedValues.includes(option.value);
      });
    });
  };

  questionSelects.forEach((select) => {
    const number = select.name.match(/question_(\d+)/)?.[1];
    const answer = number
      ? select.form?.querySelector(`[name="answer_${number}"]`)
      : null;
    if (!answer) return;

    const updateExample = () => {
      const question = (select.options[select.selectedIndex]?.text || "").toLowerCase();
      const match = examples.find(([phrase]) => question.includes(phrase));
      answer.placeholder = match
        ? `e.g. ${match[1]}`
        : "Choose a question to see an answer example";
    };

    select.addEventListener("change", () => {
      updateExample();
      syncQuestionChoices();
    });
    updateExample();
  });
  syncQuestionChoices();
});

// Three-step registration wizard. Server-side validation remains authoritative.
(function () {
  const initRegisterWizard = () => {
    const wizard = document.querySelector("[data-register-wizard]");
    if (!wizard || wizard.dataset.wizardReady === "1") return;
    wizard.dataset.wizardReady = "1";

    const steps = [...wizard.querySelectorAll("[data-register-step]")];
    const progressItems = [...document.querySelectorAll("[data-progress-item]")];
    let currentStep = 1;

    const showStep = (stepNumber) => {
      const target = steps.find((step) => Number(step.dataset.registerStep) === stepNumber);
      if (!target) return;
      currentStep = stepNumber;
      steps.forEach((step) => {
        const active = step === target;
        step.hidden = !active;
        step.classList.toggle("is-active", active);
        step.setAttribute("aria-hidden", String(!active));
      });
      progressItems.forEach((item) => {
        const number = Number(item.dataset.progressItem);
        item.classList.toggle("is-active", number === stepNumber);
        item.classList.toggle("is-complete", number < stepNumber);
      });
      target.scrollIntoView({ behavior: "smooth", block: "nearest" });
    };

    const validateStep = (stepNumber) => {
      const step = wizard.querySelector(`[data-register-step="${stepNumber}"]`);
      if (!step) return true;
      for (const field of step.querySelectorAll("input, select, textarea")) {
        if (!field.checkValidity()) {
          field.reportValidity();
          field.focus();
          return false;
        }
      }
      if (stepNumber === 2) {
        const password = wizard.querySelector('input[name="password"]');
        const confirm = wizard.querySelector('input[name="confirm_password"]');
        if (password && confirm && password.value !== confirm.value) {
          confirm.setCustomValidity("Passwords do not match.");
          confirm.reportValidity();
          confirm.focus();
          confirm.setCustomValidity("");
          return false;
        }
      }
      return true;
    };

    wizard.querySelectorAll("[data-next-step]").forEach((button) => {
      button.addEventListener("click", (event) => {
        event.preventDefault();
        const nextStep = Number(button.dataset.nextStep);
        if (validateStep(currentStep)) showStep(nextStep);
      });
    });
    wizard.querySelectorAll("[data-prev-step]").forEach((button) => {
      button.addEventListener("click", (event) => {
        event.preventDefault();
        showStep(Number(button.dataset.prevStep));
      });
    });
    wizard.addEventListener("submit", (event) => {
      if (currentStep !== 3 || !validateStep(3)) event.preventDefault();
    });
    showStep(1);
  };

  window.initRegisterWizard = initRegisterWizard;
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initRegisterWizard, { once: true });
  } else {
    initRegisterWizard();
  }
})();
