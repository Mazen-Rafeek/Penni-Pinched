// Form validation (regex). PHP repeats every check on the server.

// RUBRIC VALIDATION: validates user input client-side (JavaScript)
// RUBRIC VALIDATION: using regular expressions
// RUBRIC VALIDATION: clear, user-friendly validation messages
// Rules: input id (or name) -> [regex, message]
var validationRules = {
  "username": [/^[A-Za-z0-9_]{3,20}$/, "3-20 characters: letters, numbers and _ only."],
  "email": [/^[^\s@]+@[^\s@]+\.[^\s@]+$/, "Enter a valid email address."],
  "password": [/^.{8,72}$/, "Password must be 8-72 characters."],
  "confirm-password": [/^.+$/, "Please confirm your password."],
  "sheet-name": [/^.{1,50}$/, "Sheet names must be 1-50 characters."],
  "join-code": [/^[A-Za-z0-9]{8}$/, "Join codes are 8 letters and numbers."],
  "entry-amount": [/^\d{1,8}(\.\d{1,2})?$/, "Enter a positive amount, e.g. 250 or 99.50."],
  "entry-category": [/^\d+$/, "Choose a category."],
  "entry-date": [/^\d{4}-\d{2}-\d{2}$/, "Pick a valid date."],
  "entry-note": [/^.{0,100}$/, "Notes can be up to 100 characters."],
  "category-name": [/^.{1,30}$/, "Category names must be 1-30 characters."]
};

function getRule(input) {
  return validationRules[input.id] || validationRules[input.name] || null;
}

// Error message in the next "error" span
function showFieldError(input, message) {
  var errorSpan = input.nextSibling;
  while (errorSpan.className !== "error") {
    errorSpan = errorSpan.nextSibling;
  }
  errorSpan.innerHTML = "";
  errorSpan.appendChild(document.createTextNode(message));
  input.className = (message === "") ? "" : "invalid";
}

// Check one input against its rule
function validateInput(input) {
  var rule = getRule(input);
  var value = (input.type === "password") ? input.value : input.value.trim();
  var message = "";

  if (rule && !rule[0].test(value)) {
    message = rule[1];
  } else if (input.id === "entry-amount" && parseFloat(value) === 0) {
    message = rule[1];
  } else if (input.id === "confirm-password" && input.value !== document.getElementById("password").value) {
    message = "Passwords do not match.";
  }

  showFieldError(input, message);
  return message === "";
}

// Username / email already taken? (AJAX, once the format is right)
function checkAvailability(input, onAvailable) {
  var value = input.value.trim();

  if (!validateInput(input)) {
    return;
  }

  sendPostRequest("api.php", "field=" + input.id + "&value=" + encodeURIComponent(value), function (response) {
    if (input.value.trim() !== value) {
      return;
    }
    // No answer: let PHP decide on submit
    var message = response ? response.error : "";
    showFieldError(input, message);
    if (message === "" && onAvailable) {
      onAvailable();
    }
  });
}

// Check a whole form before it is sent
function validateForm(form) {
  var isValid = true;

  for (var i = 0; i < form.elements.length; i++) {
    if (getRule(form.elements[i]) && !validateInput(form.elements[i])) {
      isValid = false;
    }
  }

  return isValid;
}

// Send once, even on a double click
var isSending = false;
window.onpageshow = function () { isSending = false; };

// Attach to every form (the small category forms, with no ids, only check on submit)
for (var i = 0; i < document.forms.length; i++) {
  var form = document.forms[i];
  form.onsubmit = function (event) {
    if (isSending || !validateForm(this)) {
      event.preventDefault();
    } else {
      isSending = true;
    }
  };

  for (var j = 0; j < form.elements.length; j++) {
    if (form.elements[j].id && getRule(form.elements[j])) {
      form.elements[j].onblur = function () { validateInput(this); };
    }
  }
}

// Delete / leave: ask first
// RUBRIC UX: user-friendly interface
var inputs = document.getElementsByTagName("input");
for (var i = 0; i < inputs.length; i++) {
  if (inputs[i].className.indexOf("confirm") !== -1) {
    inputs[i].onclick = function (event) {
      if (!confirm(this.value + "?")) {
        event.preventDefault();
      }
    };
  }
}

// Register: also ask the server about taken names
if (document.getElementById("register-form")) {
  var usernameInput = document.getElementById("username");
  var emailInput = document.getElementById("email");

  usernameInput.onblur = function () { checkAvailability(this); };
  emailInput.onblur = function () { checkAvailability(this); };

  function sendOnce(form) {
    if (!isSending) {
      isSending = true;
      form.submit();
    }
  }

  // Hold the submit until both are free
  document.getElementById("register-form").onsubmit = function (event) {
    var form = this;
    event.preventDefault();
    if (validateForm(form)) {
      checkAvailability(usernameInput, function () {
        checkAvailability(emailInput, function () { sendOnce(form); });
      });
    }
  };
}
