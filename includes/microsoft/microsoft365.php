<?php
/**
 * Microsoft 365 Integration
 * Outlook, Teams, OneDrive, SharePoint, Graph API
 */
class Microsoft365
{
    private $clientId;
    private $clientSecret;
    private $tenantId;
    private $redirectUri;
    private $accessToken;

    public function __construct($clientId, $clientSecret, $tenantId, $redirectUri, $accessToken = '')
    {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->tenantId = $tenantId;
        $this->redirectUri = $redirectUri;
        $this->accessToken = $accessToken;
    }

    public function getAuthUrl($scopes)
    {
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', $scopes),
            'response_mode' => 'query'
        ];
        return 'https://login.microsoftonline.com/' . $this->tenantId . '/oauth2/v2.0/authorize?' . http_build_query($params);
    }

    public function exchangeCode($code)
    {
        $ch = curl_init('https://login.microsoftonline.com/' . $this->tenantId . '/oauth2/v2.0/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'code' => $code,
                'redirect_uri' => $this->redirectUri,
                'grant_type' => 'authorization_code'
            ])
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($response, true);
        return [
            'access_token' => $data['access_token'] ?? '',
            'refresh_token' => $data['refresh_token'] ?? '',
            'expires_in' => $data['expires_in'] ?? 3600
        ];
    }

    public function graphApi($endpoint, $method = 'GET', $data = [])
    {
        $url = 'https://graph.microsoft.com/v1.0' . $endpoint;
        $ch = curl_init($url);
        $headers = [
            'Authorization: Bearer ' . $this->accessToken,
            'Content-Type: application/json'
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers
        ]);

        if (in_array($method, ['POST', 'PATCH', 'PUT'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    // ─── Outlook Email ───
    public function sendEmail($to, $subject, $body, $fromEmail = '')
    {
        $email = [
            'message' => [
                'subject' => $subject,
                'body' => ['contentType' => 'HTML', 'content' => $body],
                'toRecipients' => [['emailAddress' => ['address' => $to]]]
            ]
        ];
        if ($fromEmail) $email['message']['from'] = ['emailAddress' => ['address' => $fromEmail]];
        return $this->graphApi('/me/sendMail', 'POST', $email);
    }

    public function listMessages($top = 20)
    {
        return $this->graphApi('/me/messages?$top=' . $top . '&$orderby=receivedDateTime desc');
    }

    public function getMessage($messageId)
    {
        return $this->graphApi('/me/messages/' . $messageId);
    }

    public function createDraft($to, $subject, $body)
    {
        return $this->graphApi('/me/messages', 'POST', [
            'subject' => $subject,
            'body' => ['contentType' => 'HTML', 'content' => $body],
            'toRecipients' => [['emailAddress' => ['address' => $to]]],
            'isDraft' => true
        ]);
    }

    // ─── Outlook Calendar ───
    public function createCalendarEvent($eventData)
    {
        $event = [
            'subject' => $eventData['title'] ?? '',
            'body' => ['contentType' => 'HTML', 'content' => $eventData['description'] ?? ''],
            'start' => ['dateTime' => $eventData['start'], 'timeZone' => $eventData['timezone'] ?? 'UTC'],
            'end' => ['dateTime' => $eventData['end'], 'timeZone' => $eventData['timezone'] ?? 'UTC'],
            'location' => ['displayName' => $eventData['location'] ?? ''],
            'attendees' => array_map(function($a) { return ['emailAddress' => ['address' => $a]]; }, $eventData['attendees'] ?? []),
            'allowNewTimeProposals' => true,
            'isOnlineMeeting' => true,
            'onlineMeetingProvider' => 'teamsForBusiness'
        ];
        return $this->graphApi('/me/events', 'POST', $event);
    }

    public function listCalendarEvents($top = 20)
    {
        return $this->graphApi('/me/events?$top=' . $top . '&$orderby=start/dateTime desc');
    }

    public function updateCalendarEvent($eventId, $eventData)
    {
        return $this->graphApi('/me/events/' . $eventId, 'PATCH', $eventData);
    }

    public function deleteCalendarEvent($eventId)
    {
        return $this->graphApi('/me/events/' . $eventId, 'DELETE');
    }

    public function getOnlineMeeting($eventId)
    {
        $result = $this->graphApi('/me/events/' . $eventId);
        if (isset($result['onlineMeeting']['joinUrl'])) {
            return $result['onlineMeeting']['joinUrl'];
        }
        return '';
    }

    // ─── Teams ───
    public function createTeam($teamName, $description = '')
    {
        return $this->graphApi('/teams', 'PUT', [
            'template@odata.bind' => 'https://graph.microsoft.com/v1.0/teamsTemplates(\'standard\')',
            'displayName' => $teamName,
            'description' => $description
        ]);
    }

    public function listTeams()
    {
        return $this->graphApi('/me/joinedTeams');
    }

    public function sendTeamsMessage($teamId, $channelId, $message)
    {
        return $this->graphApi('/teams/' . $teamId . '/channels/' . $channelId . '/messages', 'POST', [
            'body' => ['content' => $message, 'contentType' => 'text']
        ]);
    }

    public function createTeamsMeeting($subject, $start, $end, $attendees = [])
    {
        $meeting = [
            'subject' => $subject,
            'startDateTime' => $start,
            'endDateTime' => $end,
            'participants' => [
                'attendees' => array_map(function($a) { return ['type' => 'required', 'identity' => ['user' => ['id' => $a]]]; }, $attendees)
            ]
        ];
        return $this->graphApi('/me/onlineMeetings', 'POST', $meeting);
    }

    // ─── OneDrive ───
    public function listDriveFiles($top = 20)
    {
        return $this->graphApi('/me/drive/root/children?$top=' . $top);
    }

    public function uploadFile($fileName, $content)
    {
        $result = $this->graphApi('/me/drive/root:/' . $fileName . ':/content', 'PUT', $content);
        return $result;
    }

    public function createFolder($folderName)
    {
        return $this->graphApi('/me/drive/root/children', 'POST', [
            'name' => $folderName,
            'folder' => new stdClass(),
            '@microsoft.graph.conflictBehavior' => 'rename'
        ]);
    }

    public function shareFile($itemId, $email, $role = 'read')
    {
        return $this->graphApi('/me/drive/items/' . $itemId . '/invite', 'POST', [
            'recipients' => [['email' => $email]],
            'roles' => [$role],
            'requireSignIn' => true,
            'sendInvitation' => true
        ]);
    }

    // ─── Contacts ───
    public function listContacts($top = 50)
    {
        return $this->graphApi('/me/contacts?$top=' . $top);
    }

    public function createContact($contactData)
    {
        return $this->graphApi('/me/contacts', 'POST', [
            'givenName' => $contactData['first_name'] ?? '',
            'surname' => $contactData['last_name'] ?? '',
            'emailAddresses' => [['address' => $contactData['email'] ?? '', 'type' => 'work']],
            'businessPhones' => [$contactData['phone'] ?? ''],
            'companyName' => $contactData['company'] ?? '',
            'jobTitle' => $contactData['title'] ?? ''
        ]);
    }

    // ─── Users (Admin) ───
    public function listUsers($top = 20)
    {
        return $this->graphApi('/users?$top=' . $top . '&$select=displayName,mail,userPrincipalName,id');
    }

    public function createUser($userData)
    {
        return $this->graphApi('/users', 'POST', [
            'accountEnabled' => true,
            'displayName' => $userData['name'],
            'mailNickname' => strtolower(str_replace(' ', '.', $userData['name'])),
            'userPrincipalName' => $userData['email'],
            'passwordProfile' => ['forceChangePasswordNextSignIn' => true, 'password' => $userData['password']]
        ]);
    }

    // ─── SharePoint ───
    public function listSharePointSites()
    {
        return $this->graphApi('/sites?search=*');
    }

    public function uploadToSharePoint($siteId, $driveId, $fileName, $content)
    {
        return $this->graphApi('/sites/' . $siteId . '/drives/' . $driveId . '/root:/' . $fileName . ':/content', 'PUT', $content);
    }
}
