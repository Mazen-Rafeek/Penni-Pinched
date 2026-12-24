// AJAX helper (reusable, JSON)
function sendPostRequest(url, requestBody, onResponse) {
  var request = new XMLHttpRequest();

  request.onreadystatechange = function () {
    if (request.readyState === 4) {
      var response = null;
      if (request.status === 200) {
        try {
          // Parse JSON
          response = JSON.parse(request.responseText);
        } catch (parseError) {
          response = null;
        }
      }
      onResponse(response);
    }
  };

  request.open("POST", url, true);
  request.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
  request.send(requestBody);
}
