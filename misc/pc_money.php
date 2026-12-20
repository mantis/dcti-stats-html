<?php
# $Id: pc_money.php,v 1.7 2004/07/16 20:45:27 decibel Exp $
# vi: ts=2 sw=2 tw=120 syntax=php

include "../etc/global.php";

$app = App::boot();
$gproj = $app->project;
$app->title = "Disposition of Prize Money";

$prize = DBValue::number($gproj->prize);
if ($prize == 0) {
  print "
    <div class=\"mx-auto max-w-md rounded-lg border border-slate-200 bg-white p-6 text-center text-sm text-slate-600 shadow-sm\">
      Sorry, there's no prize for this contest.
    </div>";
 exit;
}

$fmt_prize = number_style_convert($prize);
$winner_amount = number_style_convert($prize * 0.6);
$ten_percent = number_style_convert($prize * 0.1);
$remaining_amount = number_style_convert($prize * 0.2);

$scoreboard = $app->projectStats->nonprofitVotes($gproj->id);
$winner = $scoreboard[0] ?? null;
$winner_name = safe_display($winner->name ?? 'Not yet determined');
$remaining_recipient = $winner?->nonprofit === 1
    ? safe_display($scoreboard[1]->name ?? 'Not yet determined')
    : 'distributed.net';

print "
  <div class=\"mx-auto max-w-2xl space-y-8\">

    <div class=\"overflow-hidden rounded-lg border border-slate-200 shadow-sm\">
      <div class=\"phead2 bg-slate-100 py-2 text-center\">The US\$$fmt_prize prize will be divided as follows</div>
      <table class=\"w-full text-sm\">
        <tr class=\"border-b border-slate-100\">
          <td class=\"py-1.5 px-3\">$winner_name</td>
          <td class=\"py-1.5 px-3 text-right tabular-nums\">US\$$winner_amount</td>
        </tr>
        <tr class=\"border-b border-slate-100\">
          <td class=\"py-1.5 px-3\">The individual who finds the key</td>
          <td class=\"py-1.5 px-3 text-right tabular-nums\">US\$$ten_percent</td>
        </tr>
        <tr class=\"border-b border-slate-100\">
          <td class=\"py-1.5 px-3\">The winning individual's team</td>
          <td class=\"py-1.5 px-3 text-right tabular-nums\">US\$$ten_percent</td>
        </tr>
        <tr>
          <td class=\"py-1.5 px-3\">$remaining_recipient</td>
          <td class=\"py-1.5 px-3 text-right tabular-nums\">US\$$remaining_amount</td>
        </tr>
      </table>
    </div>

    <div>
      <h2 class=\"mb-2 text-lg font-semibold text-slate-900\">How this is determined</h2>
      <div class=\"space-y-3 text-sm leading-relaxed text-slate-700\">
        <p>Each individual participant involved in the effort is allowed to select which non-profit he or she would prefer to send the prize money. Each person will be given one vote per block submitted. The non-profit that receives the most votes will be given 60% of the prize money.</p>
        <p>Of the remaining 40%, 10% will be given to the individual who finds the key and 10% will be given to that person's team. If the winning individual is NOT on a team when they find the key, they will receive the entire 20%.</p>
        <p>The 20% remaining will be retained by distributed.net to fund additional projects.</p>
        <p>If distributed.net is, however, selected as the recipient non-profit, the 20% that would have otherwise gone to distributed.net will instead be given to the runner-up non-profit.</p>
        <p>Is everyone confused yet?</p>
        <p>To choose your non-profit, simply edit your participant information. If you know your email address and stats password, you can do so <a class=\"text-indigo-600 hover:text-indigo-800 hover:underline\" href=\"/participant/pedit.php\">here and now</a>.</p>
      </div>
    </div>

    <div class=\"overflow-hidden rounded-lg border border-slate-200 shadow-sm\">
      <div class=\"phead2 bg-slate-100 py-2 text-center\">Current Voting Scoreboard</div>
      <table class=\"w-full text-sm dt\">
        <thead><tr>
          <th class=\"thead text-left\">Non-Profit</th>
          <th class=\"thead text-right\">Votes</th>
          <th class=\"thead text-right\">Supporters</th>
        </tr></thead>";
 foreach ($scoreboard as $entry) {
   $name = safe_display($entry->name);
   $votes = number_style_convert($entry->votes);
   $people = number_style_convert($entry->people);
   print "
        <tr>
          <td>$name</td>
          <td class=\"n\">$votes</td>
          <td class=\"n\">$people</td>
        </tr>";
 }
 print "
      </table>
    </div>

    <div class=\"overflow-hidden rounded-lg border border-slate-200 shadow-sm\">
      <div class=\"phead2 bg-slate-100 py-2 text-center\">Non-Profit Information and Links</div>
      <div class=\"divide-y divide-slate-100\">";
 foreach (array_reverse($scoreboard) as $entry) {
   $name = safe_display($entry->name);
   $url = safe_display($entry->url ?? '');
   $comments = safe_display($entry->comments ?? '');
   print "
        <div class=\"p-3\">
          <a class=\"font-semibold text-indigo-600 hover:text-indigo-800 hover:underline\" href=\"$url\">$name</a>
          <p class=\"mt-1 text-sm text-slate-700\">$comments</p>
        </div>";
 }

?>
      </div>
    </div>

  </div>
