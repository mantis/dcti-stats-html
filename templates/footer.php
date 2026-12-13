<?php $app = App::get(); ?>
    </main>

    <footer class="mt-auto border-t border-slate-200 bg-white">
<?php if( $app->lastupdate !== null ) { ?>
     <div class="border-b border-slate-100 bg-amber-50 text-center text-xs text-amber-700 py-1.5 px-4">
<?php if( $app->lastupdate <> "" ) { ?>
      Data shown reflects all blocks received as of <?=$app->lastupdate?> at 23:59 UTC. Current time is <?=gmdate('d-M-Y H:i:s')?>.
<?php } else { ?>
      Update currently in progress...
<?php } ?>
     </div>
<?php } ?>
     <div class="px-4 py-6 text-center text-xs text-slate-400">
      Built with <a class="hover:underline hover:text-slate-500" href="https://www.php.net">PHP</a> and <a class="hover:underline hover:text-slate-500" href="https://www.postgresql.org/">PostgreSQL</a>
     </div>
    </footer>
   </div>
  </div>
<?php
    if($app->debug) {
        $queries = $app->db->get_queries();
        ?>
        <script>
          console.groupCollapsed("Debug: Total queries: <?=count($queries)?>, <?=sprintf('%.1f', array_sum(array_column($queries, 2)) * 1000)?> ms");
          <?php foreach ($queries as $query) { ?>
          console.log("<?=sprintf('%.1f ms, %d rows%s', $query[2] * 1000, $query[3], $query[1] ? '' : ', FAILED')?>", <?=json_encode($query[0], JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE)?>);
          <?php } ?>
          console.groupEnd();
        </script>
        <?php
    }
?>

<script src="https://www.google-analytics.com/urchin.js" type="text/javascript">
</script>
<script type="text/javascript">
_uacct = "UA-327688-4";
urchinTracker();
</script>

 </body>
</html>
