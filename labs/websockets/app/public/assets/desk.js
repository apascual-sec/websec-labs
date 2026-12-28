// The clerk's desk: the questions bidders sent, newest last.
(function () {
  var questions = document.getElementById('questions');
  fetch('/desk/messages').then(function (reply) { return reply.json(); }).then(function (list) {
    // questions come from the "Ask the desk" form, which only takes plain text
    questions.innerHTML = list.map(function (question) {
      return '<li><b>' + question.bidder + '</b> <small>' + question.at + '</small><p>' + question.text + '</p></li>';
    }).join('') || '<li class="dim">No new questions.</li>';
  });
})();
