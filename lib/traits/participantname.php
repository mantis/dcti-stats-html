<?php

trait ParticipantName
{
    public string $display_name {
        get {
            // Emails are never shown publicly; modes 0, 1, 8 and 9 fall back to the anonymous label.
            if (in_array($this->listmode, [0, 1, 8, 9], true)) {
                return 'Participant #' . number_style_convert($this->id);
            }

            if ($this->listmode === 2) {
                return trim($this->contact_name) === ''
                    ? 'Participant #' . number_style_convert($this->id)
                    : $this->contact_name;
            }

            return 'Record error for #' . number_style_convert($this->id) . '!';
        }
    }
}
