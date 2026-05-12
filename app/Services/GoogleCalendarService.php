<?php

namespace App\Services;

use Google_Client;
use Google_Service_Calendar;
use Google_Service_Calendar_Event;
use Google_Service_Calendar_EventDateTime;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;


class GoogleCalendarService
{
    protected $client;
    protected $service;
    protected $calendarId = 'primary';

    public function __construct()
    {
        $this->client = new Google_Client();
        $this->client->setAuthConfig(storage_path('app/google_calender_client_secret.json'));
        $this->client->addScope(Google_Service_Calendar::CALENDAR);
        $this->client->setAccessType('offline');

        $accessToken = json_decode(file_get_contents(storage_path('app/google/token.json')), true);
        $this->client->setAccessToken($accessToken);

        if ($this->client->isAccessTokenExpired()) {
            $refreshToken = $this->client->getRefreshToken();
            if ($refreshToken) {
                $this->client->fetchAccessTokenWithRefreshToken($refreshToken);
                file_put_contents(storage_path('app/google/token.json'), json_encode($this->client->getAccessToken()));
            } else {
                Log::error('Google Calendar token is expired and no refresh token found.');
                throw new \Exception('Google Calendar authorization failed.');
            }
        }

        $this->service = new Google_Service_Calendar($this->client);
    }

    // Create Event
    public function createEvent($summary, $description, $start, $end, $attendees)
    {
        $eventData = [
            'summary' => $summary,
            'description' => $description,
            'start' => [
                'dateTime' => $start->toRfc3339String(),
                'timeZone' => 'Asia/Kolkata',
            ],
            'end' => [
                'dateTime' => $end->toRfc3339String(),
                'timeZone' => 'Asia/Kolkata',
            ],
            'attendees' => $attendees,
            'conferenceData' => [
                'createRequest' => [
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                    'requestId' => uniqid(),
                ],
            ],
        ];

        $event = new Google_Service_Calendar_Event($eventData);
        $createdEvent = $this->service->events->insert($this->calendarId, $event, ['conferenceDataVersion' => 1]);
        return $createdEvent;
    }

    // Update Event
    public function updateEvent($eventId, $summary, $start, $end, $attendees)
    {
        $event = $this->service->events->get($this->calendarId, $eventId);
        $event->setSummary($summary);
        $event->setStart(new Google_Service_Calendar_EventDateTime([
            'dateTime' => $start->toRfc3339String(),
            'timeZone' => 'Asia/Kolkata'
        ]));
        $event->setEnd(new Google_Service_Calendar_EventDateTime([
            'dateTime' => $end->toRfc3339String(),
            'timeZone' => 'Asia/Kolkata'
        ]));
        $event->setAttendees($attendees);

        $updatedEvent = $this->service->events->update($this->calendarId, $eventId, $event, ['conferenceDataVersion' => 1]);
        return $updatedEvent;
    }

    // Delete Event
    public function deleteEvent($eventId)
    {
        $this->service->events->delete($this->calendarId, $eventId);
    }

    // Get Event
    public function getEvent($eventId)
    {
        return $this->service->events->get($this->calendarId, $eventId);
    }

    

    // ICS Generation (for email invites)
    public function generateICS($start, $end, $meetLink, $subject)
    {
        $icsTemplate = "BEGIN:VCALENDAR\nVERSION:2.0\nPRODID:-//YourCompany//NONSGML v1.0//EN\nBEGIN:VEVENT\nSUMMARY:{$subject}\nDESCRIPTION:Google Meet link: {$meetLink}\nDTSTART;TZID=Asia/Kolkata:{$start->format('Ymd\\THis')}\nDTEND;TZID=Asia/Kolkata:{$end->format('Ymd\\THis')}\nSTATUS:CONFIRMED\nBEGIN:VALARM\nTRIGGER:-PT15M\nDESCRIPTION:Reminder\nACTION:DISPLAY\nEND:VALARM\nEND:VEVENT\nEND:VCALENDAR";
        return $icsTemplate;
    }
}