'use strict';

// Keep document history independent of DOM references, view settings and server versions.
class ResourceHistory {
  constructor(content) {
    this.current = this.saved = JSON.stringify(content);
    this.past = [];
    this.future = [];
  }
  record(content, part, input = null) {
    const next = JSON.stringify(content);
    if (next === this.current) return false;
    const now = Date.now();
    if (!input || input !== this.input || now - this.last > 800) {
      this.past.push({json: this.current, part});
      if (this.past.length > 30) this.past.shift();
    }
    this.input = input;
    this.last = now;
    this.current = next;
    this.future.length = 0;
    return true;
  }
  move(forward, part) {
    const from = forward ? this.future : this.past;
    if (!from.length) return;
    (forward ? this.past : this.future).push({json: this.current, part});
    const entry = from.pop();
    this.input = null;
    this.current = entry.json;
    return {content: JSON.parse(entry.json), part: entry.part};
  }
  acknowledge(json) {
    this.saved = json;
    this.input = null;
  }
  get dirty() { return this.current !== this.saved; }
}
