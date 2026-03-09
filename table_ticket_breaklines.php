<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

function table_ticket_breaklines_config()
{
    return [
        'name' => 'Table Ticket Breaklines',
        'description' => 'View and edit the tblticketbreaklines table.',
        'version' => '1.2',
        'author' => 'WebJIVE',
        'language' => 'english',
        'fields' => [],
    ];
}

function table_ticket_breaklines_activate()
{
    return ['status' => 'success', 'description' => 'Table Ticket Breaklines activated.'];
}

function table_ticket_breaklines_deactivate()
{
    return ['status' => 'success', 'description' => 'Table Ticket Breaklines deactivated.'];
}

function table_ticket_breaklines_upgrade($vars)
{
    // Nothing to migrate for 1.0 -> 1.2
}

function table_ticket_breaklines_output($vars)
{
    $modulelink = $vars['modulelink'];
    $saved = false;
    $error = '';

    // Handle save — each line becomes a breakline row
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
        try {
            $raw = $_POST['breaklines'];
            $lines = explode("\n", $raw);

            Capsule::table('tblticketbreaklines')->truncate();

            foreach ($lines as $line) {
                // html_entity_decode ensures &gt; &lt; etc. are stored as raw > < characters
                // so WHMCS core pattern-matching against raw email text works correctly
                $value = html_entity_decode(rtrim($line, "\r"), ENT_QUOTES, 'UTF-8');
                Capsule::table('tblticketbreaklines')->insert([
                    'breakline' => $value,
                ]);
            }
            $saved = true;
        } catch (\Exception $e) {
            $error = 'Error saving data: ' . htmlspecialchars($e->getMessage());
        }
    }

    // Fetch current breaklines
    try {
        $rows = Capsule::table('tblticketbreaklines')->get();
        $lines = [];
        foreach ($rows as $row) {
            $lines[] = html_entity_decode($row->breakline, ENT_QUOTES, 'UTF-8');
        }
        $rowCount = count($lines);
    } catch (\Exception $e) {
        echo '<div class="alert alert-danger">Error reading table: '
            . htmlspecialchars($e->getMessage()) . '</div>';
        return;
    }

    // Build textarea content — one breakline per line
    $textareaValue = htmlspecialchars(implode("\n", $lines), ENT_QUOTES, 'UTF-8');

    // Alerts
    if ($saved) {
        echo '<div class="alert alert-success">'
            . '<i class="fas fa-check"></i> Table data saved successfully. '
            . '<strong>' . $rowCount . '</strong> breaklines stored.</div>';
    }
    if ($error) {
        echo '<div class="alert alert-danger">'
            . '<i class="fas fa-exclamation-triangle"></i> ' . $error . '</div>';
    }

    // Editor panel
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading">';
    echo '<h3 class="panel-title"><i class="fas fa-table"></i> Ticket Breaklines Editor</h3>';
    echo '</div>';
    echo '<div class="panel-body">';
    echo '<p class="text-muted">One breakline pattern per line. Each line becomes a row in '
        . '<code>tblticketbreaklines</code>. Empty lines will be saved as empty breaklines.</p>';

    echo '<form method="post" action="' . $modulelink . '">';
    echo '<input type="hidden" name="action" value="save">';

    echo '<div class="form-group">';
    echo '<label for="breaklines">Breakline Patterns (' . $rowCount . ' entries)</label>';
    echo '<textarea name="breaklines" id="breaklines" class="form-control" '
        . 'rows="20" style="font-family: monospace; font-size: 13px; line-height: 1.8;">'
        . $textareaValue . '</textarea>';
    echo '</div>';

    echo '<button type="submit" class="btn btn-primary">'
        . '<i class="fas fa-save"></i> Save Changes</button> ';
    echo '<a href="' . $modulelink . '" class="btn btn-default">'
        . '<i class="fas fa-undo"></i> Reload</a>';

    echo '</form>';
    echo '</div></div>';

    // Info panel
    echo '<div class="panel panel-info">';
    echo '<div class="panel-heading">';
    echo '<h3 class="panel-title"><i class="fas fa-info-circle"></i> Info</h3>';
    echo '</div>';
    echo '<div class="panel-body">';
    echo '<strong>Table:</strong> <code>tblticketbreaklines</code><br>';
    echo '<strong>Entries:</strong> ' . $rowCount . '<br>';
    echo '<small class="text-muted">Each line in the editor is saved as a separate row. '
        . 'IDs are auto-generated on save.</small>';
    echo '</div></div>';
}
