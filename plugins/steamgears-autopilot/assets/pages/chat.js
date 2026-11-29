(function () {
  var C = SGAP_CHAT;
  var log = document.getElementById("sgap-chat-log"),
    form = document.getElementById("sgap-chat-form"),
    input = document.getElementById("sgap-chat-input"),
    send = document.getElementById("sgap-chat-send"),
    sug = document.getElementById("sgap-chat-suggest");

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  function md(t) {
    var out = [], list = false;
    esc(t).split("\n").forEach(function (l) {
      var m = l.match(/^\s*(?:[-*]|\d+\.)\s+(.*)$/);
      if (m) {
        if (!list) { out.push("<ul>"); list = true; }
        out.push("<li>" + inl(m[1]) + "</li>");
        return;
      }
      if (list) { out.push("</ul>"); list = false; }
      var h = l.match(/^#{1,4}\s+(.*)$/);
      out.push(h ? "<strong>" + inl(h[1]) + "</strong><br>" : (l.trim() === "" ? "<br>" : inl(l) + "<br>"));
    });
    if (list) out.push("</ul>");
    return out.join("");
  }

  function inl(s) {
    return s.replace(/\*\*(.+?)\*\*/g, "<b>$1</b>").replace(/`([^`]+)`/g, "<code>$1</code>");
  }

  function add(role, text, tools) {
    var d = document.createElement("div");
    d.className = "sgap-msg sgap-" + role;
    d.innerHTML = (role === "assistant" ? md(text) : esc(text).replace(/\n/g, "<br>")) +
      (tools && tools.length ? '<div class="sgap-msg-tools">⚙ ' + tools.map(esc).join(" · ") + "</div>" : "");
    log.appendChild(d);
    log.scrollTop = log.scrollHeight;
    return d;
  }

  if (!C.history.length) {
    add("assistant", "Hej! Jeg kan se status, skrive og godkende opslag, frigive køen og ændre indstillinger. Hvad skal vi lave?");
  }
  C.history.forEach(function (t) { add(t.role, t.content, t.tools); });
  if (C.history.length) sug.style.display = "none";

  function post(action, data) {
    var b = new URLSearchParams(data || {});
    b.append("action", action);
    b.append("nonce", C.nonce);
    b.append("thread", C.thread || "");
    return fetch(C.ajax, { method: "POST", credentials: "same-origin", body: b }).then(function (r) { return r.json(); });
  }

  function ask(text) {
    text = text.trim();
    if (!text) return;
    sug.style.display = "none";
    add("user", text);
    input.value = "";
    send.disabled = true;
    input.disabled = true;
    var wait = add("assistant", "");
    wait.classList.add("sgap-typing");
    wait.innerHTML = "<span></span><span></span><span></span>";
    post("sgap_chat", { message: text }).then(function (j) {
      wait.remove();
      if (j && j.success) {
        if (j.data.thread) C.thread = j.data.thread;
        add("assistant", j.data.text, j.data.tools);
      } else {
        add("error", (j && j.data) || "Something went wrong.");
      }
    }).catch(function (e) {
      wait.remove();
      add("error", "Could not reach the site: " + e.message);
    }).then(function () {
      send.disabled = false;
      input.disabled = false;
      input.focus();
    });
  }

  form.addEventListener("submit", function (e) { e.preventDefault(); ask(input.value); });
  input.addEventListener("keydown", function (e) {
    if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); ask(input.value); }
  });
  sug.addEventListener("click", function (e) {
    if (e.target.classList.contains("sgap-chip")) ask(e.target.textContent);
  });

  var tBtn = document.getElementById("sgap-chat-refresh-tools"),
    tPill = document.getElementById("sgap-chat-tools-pill");
  tBtn.addEventListener("click", function () {
    tBtn.disabled = true;
    post("sgap_chat_tools").then(function (j) {
      tBtn.disabled = false;
      if (!j || !j.success) return;
      var d = j.data;
      if (tPill) tPill.textContent = d.count + " of " + d.available + " bound";
      if (d.signature !== C.signature) {
        var added = d.count - C.tools;
        C.tools = d.count;
        C.signature = d.signature;
        add("assistant", added > 0
          ? ("Værktøjskataloget er opdateret: " + added + " nyt værktøj" + (added === 1 ? "" : "er") + " (" + d.count + " i alt).")
          : ("Værktøjskataloget ændrede sig (" + d.count + " værktøjer nu)."));
      }
    }).catch(function () { tBtn.disabled = false; });
  });
})();
