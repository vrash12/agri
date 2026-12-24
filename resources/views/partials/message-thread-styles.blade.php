<style>
  .msg-thread{display:grid;gap:12px}
  .msg-scroll{max-height:min(62vh,640px);overflow-y:auto;padding:14px;border:1px solid #dfe8e2;border-radius:14px;background:#f7faf8}
  .msg-scroll:focus-visible{outline:3px solid rgba(31,111,67,.3);outline-offset:2px}
  .msg-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px}
  .msg{max-width:min(78%,560px);padding:10px 13px;border-radius:14px;box-shadow:0 1px 2px rgba(20,40,27,.06)}
  .msg-theirs{align-self:flex-start;background:#fff;border:1px solid #e1e9e4;border-bottom-left-radius:4px;color:#20362c}
  .msg-mine{align-self:flex-end;background:#1f6f43;color:#fff;border-bottom-right-radius:4px}
  .msg-meta{display:flex;flex-wrap:wrap;gap:2px 10px;align-items:baseline;margin-bottom:4px;color:#5c6f64;font-size:11.5px}
  .msg-mine .msg-meta{color:#d7ecdf}
  .msg-meta strong{font-weight:700}
  .msg-body{margin:0;white-space:pre-wrap;overflow-wrap:anywhere;font-size:14.5px;line-height:1.5}
  .msg-empty{margin:0;padding:28px 10px;text-align:center;color:#66756d}
  .msg-older{justify-self:center;color:#1f6f43;font-size:13px;font-weight:700}
  .msg-composer{display:grid;gap:8px}
  .msg-label{color:#20362c;font-size:13px;font-weight:700}
  .msg-composer textarea{width:100%;min-height:88px;padding:11px 12px;border:1px solid #b9c8bf;border-radius:10px;background:#fff;color:#20362c;font:inherit;font-size:15px;line-height:1.5;resize:vertical}
  .msg-composer textarea:focus{border-color:#1f6f43;outline:3px solid rgba(31,111,67,.22)}
  .msg-composer-foot{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
  .msg-hint{flex:1 1 240px;color:#66756d;font-size:12.5px;line-height:1.45}
  .msg-count{color:#66756d;font-size:12px;font-variant-numeric:tabular-nums}
  .msg-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
  @media (max-width:560px){
    .msg{max-width:88%}
    .msg-scroll{max-height:58vh;padding:10px}
    .msg-composer-foot .module-button{width:100%;min-height:44px;justify-content:center}
  }
</style>
