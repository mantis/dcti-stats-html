<?php
$app = App::get();
if (isset($app->project_id)) {
    $t_project_id = "project_id=$app->project_id";
} else {
	$t_project_id = "";
}
?>
<!DOCTYPE html>
<html lang="en">
<!-- vi: ts=2 sw=2 tw=120 syntax=php
-->
 <head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>stats.distributed.net - <?php if (empty($app->no_project) && isset($app->project)) { echo $app->project->name; }?> <?=$app->title?></title>
  <link rel="stylesheet" type="text/css" href="/css/default.css" />
  <link rel="stylesheet" type="text/css" href="/css/sprites.css" />
 </head>
 <body class="bg-[#eee] text-slate-900 antialiased">
  <div class="lg:flex lg:items-start">

   <aside class="bg-[linear-gradient(to_right,#999_59px,#ccc_59px)] text-slate-800 lg:w-72 lg:shrink-0 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto">
    <div class="flex items-center py-5 pr-5">
     <a href="/" title="Stats home" class="shrink-0"><img src="/images/Web-logo.png" alt="Stats home" height="105" width="140" class="block"></a>
     <button type="button" aria-controls="site-menu" aria-expanded="false" aria-label="Menu" onclick="var m=document.getElementById('site-menu');m.classList.toggle('hidden');this.setAttribute('aria-expanded',!m.classList.contains('hidden'))" class="lg:hidden ml-auto shrink-0 rounded p-2 text-slate-800 hover:bg-slate-200 hover:text-black">
      <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
     </button>
    </div>
    <div id="site-menu" class="hidden lg:block">
    <div class="pl-[70px] pr-5 pb-6">
     <label for="project-switch" class="nav-label block">Project</label>
     <form method="GET" action="<?=empty($app->no_project) ? $app->myname : '/projects.php'?>" class="flex gap-1.5">
      <?php foreach ( $_GET as $t_gk => $t_gv ) { if ( $t_gk != 'project_id' && is_string($t_gv) ) { ?>
       <input type="hidden" name="<?=htmlspecialchars($t_gk)?>" value="<?=htmlspecialchars(stripslashes($t_gv))?>">
      <?php } } ?>
      <select id="project-switch" name="project_id" onchange="this.form.submit()" class="min-w-0 flex-1 rounded border-0 bg-white px-2 py-1.5 text-slate-800 focus:ring-2 focus:ring-indigo-500">
       <?php if ( !empty($app->no_project) ) { ?><option value="" selected disabled>Select a project&hellip;</option><?php } ?>
       <?php
         $t_groups = array('Active' => array(), 'Completed' => array());
         foreach ( App::project_options( $app->project_filter ) as $t_pid => $t_plabel ) {
           $t_groups[App::is_completed($t_pid) ? 'Completed' : 'Active'][$t_pid] = $t_plabel;
         }
         foreach ( array_filter($t_groups) as $t_group => $t_options ) { ?>
        <optgroup label="<?=$t_group?>">
         <?php foreach ( $t_options as $t_pid => $t_plabel ) { ?>
          <option value="<?=$t_pid?>" <?=(empty($app->no_project) && $t_pid == $app->project_id) ? 'selected' : ''?>><?=safe_display($t_plabel)?></option>
         <?php } ?>
        </optgroup>
       <?php } ?>
      </select>
      <noscript><input class="rounded bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-indigo-500 cursor-pointer" type="submit" value="Go"></noscript>
     </form>
    </div>
    
    <nav class="pl-[70px] pr-5 pb-6">
     <div class="nav-group">
      <div class="nav-label">Project Stats</div>
      <div>
       <a class="nav-link" href="/projects.php?<?=$t_project_id?>">Overall Project Stats</a>
       <a class="nav-link" href="/keyrate.php?<?=$t_project_id?>">Keyrate History</a>
       <a class="nav-link" href="/misc/participation.php?<?=$t_project_id?>">Participation History</a>
       <a class="nav-link" href="/misc/platformlist.php?<?=$t_project_id?>&amp;view=tco">CPU/OS Distribution</a>
       <a class="nav-link" href="/misc/countries.php?<?=$t_project_id?>">Participating Countries</a>
      </div>
     </div>

     <div class="nav-group">
      <div class="nav-label">Participant Stats</div>
      <div>
       <a class="nav-link" href="/participant/plist.php?<?=$t_project_id?>&amp;low=1&amp;limit=100">Top 100 Participants Overall</a>
       <a class="nav-link" href="/participant/plist.php?<?=$t_project_id?>&amp;low=1&amp;limit=100&amp;source=y">Top 100 Participants Yesterday</a>
      </div>
      <form method="GET" name="par-search" id="par-search" action="/participant/psearch.php" class="mt-2 flex gap-1.5">
       <input type="hidden" name="project_id" value="<?=$app->project_id ?? ""?>">
       <input class="min-w-0 flex-1 rounded border-0 bg-white px-2 py-1 text-slate-800 placeholder-slate-500 focus:ring-2 focus:ring-indigo-500" type="text" name="st" size="16" maxlength="42" placeholder="Search participants">
       <input class="rounded bg-indigo-600 px-3 py-1 font-medium text-white hover:bg-indigo-500 cursor-pointer" type="submit" value="Go">
      </form>
     </div>

     <div class="nav-group">
      <div class="nav-label">Team Stats</div>
      <div>
       <a class="nav-link" href="/team/tlist.php?<?=$t_project_id?>&amp;low=1&amp;limit=100">Top 100 Teams Overall</a>
       <a class="nav-link" href="/team/tlist.php?<?=$t_project_id?>&amp;low=1&amp;limit=100&amp;source=y">Top 100 Teams Yesterday</a>
      </div>
      <form id="team-search" name="team-search" method="GET" action="/team/tsearch.php" class="mt-2 flex gap-1.5">
       <input type="hidden" name="project_id" value="<?=$app->project_id ?? ""?>">
       <input class="min-w-0 flex-1 rounded border-0 bg-white px-2 py-1 text-slate-800 placeholder-slate-500 focus:ring-2 focus:ring-indigo-500" type="text" name="st" size="16" maxlength="32" placeholder="Search teams">
       <input class="rounded bg-indigo-600 px-3 py-1 font-medium text-white hover:bg-indigo-500 cursor-pointer" type="submit" value="Go">
      </form>
     </div>

     <div class="nav-group">
      <div class="nav-label">My Account</div>
      <div>
       <a class="nav-link" href="/participant/pedit.php?project_id=<?=isset($app->project) ? $app->project->id : ""?>">Edit your Information</a>
       <a class="nav-link" href="/team/newteam.php">Create a new Team</a>
      </div>
     </div>

     <div class="nav-group">
      <div class="nav-label">distributed.net</div>
      <div>
       <a class="nav-link" href="https://www.distributed.net/News">News</a>
       <a class="nav-link" href="https://www.distributed.net/Howto">How to Help</a>
       <a class="nav-link" href="https://www.distributed.net/Discussion">Discussion</a>
      </div>
     </div>
    </nav>
    </div>
   </aside>

   <div class="min-w-0 flex-1 lg:flex lg:flex-col lg:min-h-screen">
    <div class="flex items-center justify-between gap-4 border-b-2 border-indigo-500 bg-[#bbb] px-6 py-4">
     <?php if ($app->title !== '') { 
        $t_pname = (empty($app->no_project) && isset($app->project)) ? $app->project->name : '';
        $t_h1 = ($t_pname !== '' && !str_starts_with($app->title, $t_pname)) ? safe_display($t_pname) . ' &ndash; ' . $app->title : $app->title;
      ?>
      <h1 class="m-0 text-2xl font-bold tracking-tight text-slate-900"><?=$t_h1?></h1>
     <?php } ?>
    </div>

<?php if ( App::is_completed( $app->project_id ) ) { ?>
    <div class="border-b border-slate-200 bg-slate-50 px-4 py-2 text-center text-xs text-slate-600">
     This project is <span class="font-semibold text-slate-900">completed</span> &mdash; its keyspace has been fully searched. Historical statistics remain available below.
    </div>
<?php } ?>

    <main class="max-w-5xl w-full flex-1 p-6">
