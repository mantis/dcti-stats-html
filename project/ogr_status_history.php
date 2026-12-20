<?php
// ************ OGR Status History                   ***
// * start_date    - The date to start on
// * end_date      - The date to end on
// * stubspace_id  - The Stubspace # to report on [default: all]
// * output_format - The format to output using, default CSV

// ************ Setup any USE statements and initialize variables
include "../etc/global.php";

$app = App::boot();
include "../etc/markup.php";

function print_usage_message(string $error, bool $addHeader = false): void
{
  if($addHeader)
  {
    header("Content-Type: text/plain");
  }
  echo $error . "\n\n";
  echo "Usage:\n"
     . "  project_id    == The project to do stubspace reporting on\n"
     . "  stubspace_id  == [optional] The specific stubspace to report on\n"
     . "  start_date    == [optional, default: 30 days ago, format example: 01-Apr-2008]\n"
     . "                   The date to start pulling data\n"
     . "  end_date      == [optional, default: today, format example: 01-Apr-2008]\n"
     . "                   The last date to pull data for\n"
     . "  output_format == The output format you'd prefer [xml, csv, txt]\n";

  echo "\nUsage Example:\n"
     . "  ogr_status_history.php?project_id=25&output_format=xml\n\n";
}

$stubspace_id = isset($_GET['stubspace_id']) ? (int)App::request_string('stubspace_id', 'get') : null;

if(isset($_GET['output_format']))
{
  $output_format = strtolower(App::request_string('output_format', 'get'));
}
else
{
  print_usage_message("You must specify an output format", true);
  exit(1);
}

$end_date = time();
if(isset($_GET['end_date']))
{
  $end_date = strtotime(App::request_string('end_date', 'get'));
}
if(!$end_date)
{
  print_usage_message("Invalid End Date Specified", true);
  exit(1);
}

$start_date = time() - 30 * 86400; // last 30 days
if(isset($_GET['start_date']))
{
  $start_date = strtotime(App::request_string('start_date', 'get'));
}
if(!$start_date)
{
  print_usage_message("Invalid Start Date Specified", true);
  exit(1);
}

$results = $app->ogrStubspaces->history($start_date, $end_date, $stubspace_id);

if($output_format == 'csv' || $output_format == 'txt')
{
  // the header information
  if($output_format == 'csv')
  {
    header("Content-Type: text/csv");
    header("Content-Disposition: download;filename=stubspace_stats.csv");

    echo "Date,Stubspace,PctComp,Total Stubs,Stubs Done,Stubs Verified,Change,3DAvg Change,7DAvg Change,14DAvg Change,30DAvg Change\r\n";
    $delimiter = ",";
  }
  else
  {
    header("Content-Type: text/plain");
    header("Content-Disposition: download;filename=stubspace_stats.txt");

    echo "Date\tStubspace\tPctComp\tTotal Stubs\tStubs Done\tStubs Verified\tChange\t3DAvg Change\t7DAvg Change\t14DAvg Change\t30DAvg Change\r\n";
    $delimiter = "\t";
  }

  foreach ($results as $row)
  {
    echo $row->reportDate() . $delimiter .
	 $row->stubspace_id . $delimiter .
	 ($row->completionFraction() * 100) . $delimiter .
	 $row->total_stubs . $delimiter .
	 $row->stubs_done . $delimiter .
	 $row->stubs_verified . $delimiter .
	 $row->stub_delta . $delimiter .
	 $row->delta_3day_average . $delimiter .
	 $row->delta_7day_average . $delimiter .
	 $row->delta_14day_average . $delimiter .
	 $row->delta_30day_average .
	 "\r\n";
  } 
}
elseif ($output_format == 'xml')
{
  header("Content-Type: text/xml");
  header("Content-Disposition: download;filename=stubspace_stats.xml");

  echo "<"."?xml version='1.0' standalone='yes'?".">\n";
  echo "<!-- \n";
  print_usage_message("API Documentation:");
  echo "  -->\n";
  echo "<stubspace-stats>\n";
  foreach ($results as $row)
  {
    echo "  <stubspace-stat" .
         " date='".$row->reportDate() . "' " .
         " stubspace-id='" . $row->stubspace_id . "' " .
         " percent-complete='" . ($row->completionFraction() * 100) . "' " .
         " total-stubs='".$row->total_stubs . "' " .
         " stubs-done='".$row->stubs_done . "' " .
         " stubs-verified='".$row->stubs_verified . "' " .
         " stub-delta='".$row->stub_delta . "' " .
         " delta-3day-average='".$row->delta_3day_average . "' " .
         " delta-7day-average='".$row->delta_7day_average . "' " .
         " delta-14day-average='".$row->delta_14day_average . "' " .
         " delta-30day-average='".$row->delta_30day_average . "' " .
         " />\n";
  }

  echo "</stubspace-stats>\n";
}
else
{
  print_usage_message("Invalid Output Format Specified", true);
  exit(1);
}
