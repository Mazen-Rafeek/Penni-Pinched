// Sheet page

var monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
var pieColors = ["#d65d0e", "#d79921", "#98971a", "#689d6a", "#458588", "#b16286", "#cc241d", "#928374"];

// Helpers
function padTwoDigits(number) {
  return (number < 10) ? "0" + number : "" + number;
}

function toDateString(date) {
  return date.getFullYear() + "-" + padTwoDigits(date.getMonth() + 1) + "-" + padTwoDigits(date.getDate());
}

function formatDate(dateString) {
  return parseInt(dateString.substring(8, 10), 10) + " " + monthNames[parseInt(dateString.substring(5, 7), 10) - 1] + " " + dateString.substring(0, 4);
}

// RUBRIC JAVASCRIPT: use of functions (declaration, invocation, parameters, return values)
function formatMoney(amount) {
  return "EGP " + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

function appendTextElement(parent, tagName, text, className) {
  var element = document.createElement(tagName);
  element.className = className;
  element.appendChild(document.createTextNode(text));
  parent.appendChild(element);
  return element;
}

// Totals, last transactions and charts for a period
function showPeriod(periodName, startDate, endDate) {
  var totalIncome = 0;
  var totalExpenses = 0;
  var periodTransactions = [];

  for (var i = 0; i < transactions.length; i++) {
    var transaction = transactions[i];
    if (transaction.date >= startDate && transaction.date <= endDate) {
      periodTransactions.push(transaction);
      if (transaction.type === "income") {
        totalIncome += transaction.amount;
      } else {
        totalExpenses += transaction.amount;
      }
    }
  }

  document.getElementById("period-name").innerHTML = periodName;
  document.getElementById("period-dates").innerHTML = formatDate(startDate) + " - " + formatDate(endDate);
  document.getElementById("total-income").innerHTML = formatMoney(totalIncome);
  document.getElementById("total-expenses").innerHTML = formatMoney(totalExpenses);
  document.getElementById("total-savings").innerHTML = formatMoney(totalIncome - totalExpenses);
  document.getElementById("total-savings").className = (totalIncome < totalExpenses) ? "summary-value negative" : "summary-value";

  // Last transactions (already newest first)
  var tableBody = document.getElementById("recent-transactions-body");
  tableBody.innerHTML = "";
  for (var j = 0; j < periodTransactions.length && j < 5; j++) {
    var row = document.createElement("tr");
    row.className = periodTransactions[j].type;
    appendTextElement(row, "td", formatDate(periodTransactions[j].date), "");
    appendTextElement(row, "td", (periodTransactions[j].type === "income") ? "Income" : "Expense", "");
    appendTextElement(row, "td", periodTransactions[j].category, "");
    appendTextElement(row, "td", ((periodTransactions[j].type === "income") ? "+" : "-") + formatMoney(periodTransactions[j].amount), "amount");
    appendTextElement(row, "td", periodTransactions[j].username, "");
    tableBody.appendChild(row);
  }

  drawPieChart(periodTransactions);
  drawBarChart(periodTransactions, startDate, endDate);
}

// Pie chart (CSS conic-gradient)
function drawPieChart(periodTransactions) {
  var categoryTotals = Object.create(null);
  var categoryNames = [];
  var totalExpenses = 0;
  var legend = document.getElementById("pie-legend");

  for (var i = 0; i < periodTransactions.length; i++) {
    if (periodTransactions[i].type === "expense") {
      if (!(periodTransactions[i].category in categoryTotals)) {
        categoryTotals[periodTransactions[i].category] = 0;
        categoryNames.push(periodTransactions[i].category);
      }
      categoryTotals[periodTransactions[i].category] += periodTransactions[i].amount;
      totalExpenses += periodTransactions[i].amount;
    }
  }
  categoryNames.sort(function (firstName, secondName) { return categoryTotals[secondName] - categoryTotals[firstName]; });

  var colorStops = [];
  var startPercent = 0;
  legend.innerHTML = "";
  for (var j = 0; j < categoryNames.length; j++) {
    var percent = categoryTotals[categoryNames[j]] / totalExpenses * 100;
    var color = pieColors[j % pieColors.length];
    colorStops.push(color + " " + startPercent + "% " + (startPercent + percent) + "%");
    startPercent += percent;

    var legendItem = appendTextElement(legend, "li", categoryNames[j] + " " + Math.round(percent) + "%", "");
    var swatch = document.createElement("span");
    swatch.className = "swatch";
    swatch.style.backgroundColor = color;
    legendItem.insertBefore(swatch, legendItem.firstChild);
  }

  document.getElementById("pie-chart").style.background = (totalExpenses > 0) ? "conic-gradient(" + colorStops.join(", ") + ")" : "";
  if (totalExpenses === 0) {
    appendTextElement(legend, "li", "No expenses in this period.", "");
  }
}

// Bar chart (one income and one expense bar per month)
function drawBarChart(periodTransactions, startDate, endDate) {
  var chart = document.getElementById("bar-chart");
  var months = [];
  var monthTotals = {};
  var highestTotal = 0;
  var year = parseInt(startDate.substring(0, 4), 10);
  var month = parseInt(startDate.substring(5, 7), 10);

  while (year + "-" + padTwoDigits(month) <= endDate.substring(0, 7)) {
    months.push(year + "-" + padTwoDigits(month));
    monthTotals[year + "-" + padTwoDigits(month)] = { income: 0, expense: 0 };
    month++;
    if (month > 12) {
      month = 1;
      year++;
    }
  }

  for (var i = 0; i < periodTransactions.length; i++) {
    var monthKey = periodTransactions[i].date.substring(0, 7);
    monthTotals[monthKey][periodTransactions[i].type] += periodTransactions[i].amount;
    highestTotal = Math.max(highestTotal, monthTotals[monthKey][periodTransactions[i].type]);
  }

  chart.innerHTML = "";
  for (var j = 0; j < months.length; j++) {
    var group = document.createElement("div");
    group.className = "bar-group";
    var types = ["income", "expense"];
    for (var k = 0; k < types.length; k++) {
      var bar = document.createElement("div");
      bar.className = "bar " + types[k];
      bar.style.height = (highestTotal > 0 ? Math.round(monthTotals[months[j]][types[k]] / highestTotal * 150) : 0) + "px";
      group.appendChild(bar);
    }
    var label = monthNames[parseInt(months[j].substring(5, 7), 10) - 1];
    if (startDate.substring(0, 4) !== endDate.substring(0, 4)) {
      label += " '" + months[j].substring(2, 4);
    }
    appendTextElement(group, "span", label, "bar-label");
    chart.appendChild(group);
  }
}

// Overview filters
// RUBRIC FUNCTIONALITY: features work correctly and intuitively (filters, totals, charts)
if (document.getElementById("quick-filters")) {
  var periodButtons = document.getElementById("quick-filters").getElementsByTagName("button");

  for (var i = 0; i < periodButtons.length; i++) {
    periodButtons[i].onclick = function () {
      var today = new Date();
      var endDate = toDateString(today);
      var startDate = endDate;
      if (this.value === "month") {
        startDate = toDateString(new Date(today.getFullYear(), today.getMonth(), 1));
        endDate = toDateString(new Date(today.getFullYear(), today.getMonth() + 1, 0));
      } else if (this.value === "year") {
        startDate = today.getFullYear() + "-01-01";
        endDate = today.getFullYear() + "-12-31";
      }
      for (var i = 0; i < periodButtons.length; i++) {
        periodButtons[i].className = (periodButtons[i] === this) ? "btn btn-outline active" : "btn btn-outline";
      }
      showPeriod(this.innerHTML, startDate, endDate);
    };
  }

  document.getElementById("custom-range").onsubmit = function (event) {
    event.preventDefault();
    var startDate = document.getElementById("start-date").value;
    var endDate = document.getElementById("end-date").value;
    var errorSpan = document.getElementById("range-error");
    var datePattern = /^20\d{2}-\d{2}-\d{2}$/;

    errorSpan.innerHTML = "";
    if (!datePattern.test(startDate) || !datePattern.test(endDate)) {
      errorSpan.innerHTML = "Pick both a start and end date.";
      return;
    }
    for (var i = 0; i < periodButtons.length; i++) {
      periodButtons[i].className = "btn btn-outline";
    }
    if (startDate <= endDate) {
      showPeriod("Custom range", startDate, endDate);
    } else {
      showPeriod("Custom range", endDate, startDate);
    }
  };

  document.getElementById("this-month-button").onclick();
}

// RUBRIC UX: cross-browser compatibility (text box if a browser has no date picker)
// Date pickers (the HTML uses plain text boxes, XHTML 1.0 has no date type)
var dateFieldIds = ["start-date", "end-date", "entry-date", "filter-from", "filter-to"];
for (var i = 0; i < dateFieldIds.length; i++) {
  if (document.getElementById(dateFieldIds[i])) {
    document.getElementById(dateFieldIds[i]).type = "date";
  }
}

// Transactions table filter
function filterTransactions() {
  var selectedType = document.getElementById("filter-type").value;
  var selectedCategory = document.getElementById("filter-category").value;
  var fromDate = document.getElementById("filter-from").value;
  var toDate = document.getElementById("filter-to").value;
  var rows = document.getElementById("transactions-body").getElementsByTagName("tr");
  var visibleCount = 0;

  for (var i = 0; i < rows.length; i++) {
    if (rows[i].className === "empty-row") {
      continue;
    }
    var cells = rows[i].getElementsByTagName("td");
    var date = cells[0].textContent;
    var isVisible = (selectedType === "" || rows[i].className === selectedType) &&
      (selectedCategory === "" || cells[2].textContent === selectedCategory) &&
      (fromDate === "" || date >= fromDate) && (toDate === "" || date <= toDate);
    rows[i].style.display = isVisible ? "" : "none";
    if (isVisible) {
      visibleCount++;
    }
  }
  document.getElementById("transaction-count").innerHTML = visibleCount + ((visibleCount === 1) ? " transaction" : " transactions");
}

if (document.getElementById("transaction-filters")) {
  var filterIds = ["filter-type", "filter-category", "filter-from", "filter-to"];
  for (var i = 0; i < filterIds.length; i++) {
    document.getElementById(filterIds[i]).onchange = filterTransactions;
  }
}
