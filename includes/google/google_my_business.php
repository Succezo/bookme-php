<?php
/**
 * Google My Business (Google Business Profile) Integration
 * Manage reviews, posts, photos, Q&A, insights
 */
class GoogleMyBusiness
{
    private $accessToken;
    private $accountId;
    private $locationId;
    private $baseUrl = 'https://mybusiness.googleapis.com/v4';

    public function __construct($accessToken, $accountId = '', $locationId = '')
    {
        $this->accessToken = $accessToken;
        $this->accountId = $accountId;
        $this->locationId = $locationId;
    }

    private function apiCall($endpoint, $method = 'GET', $data = [])
    {
        $url = $this->baseUrl . $endpoint;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->accessToken,
                'Content-Type: application/json'
            ]
        ]);
        if ($method === 'POST' || $method === 'PATCH') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    // ─── Accounts & Locations ───
    public function listAccounts()
    {
        return $this->apiCall('/accounts');
    }

    public function listLocations($accountName)
    {
        return $this->apiCall('/' . $accountName . '/locations');
    }

    // ─── Reviews ───
    public function listReviews($locationName, $pageSize = 50)
    {
        return $this->apiCall('/' . $locationName . '/reviews?pageSize=' . $pageSize);
    }

    public function getReview($locationName, $reviewId)
    {
        return $this->apiCall('/' . $locationName . '/reviews/' . $reviewId);
    }

    public function replyToReview($locationName, $reviewId, $replyText)
    {
        return $this->apiCall('/' . $locationName . '/reviews/' . $reviewId . ':reply', 'POST', [
            'comment' => $replyText
        ]);
    }

    // ─── Posts ───
    public function createPost($locationName, $postData)
    {
        $post = [
            'languageCode' => $postData['language'] ?? 'en',
            'summary' => $postData['summary'] ?? '',
            'callToAction' => $postData['cta'] ?? ['actionType' => 'BOOK', 'url' => $postData['cta_url'] ?? ''],
            'topicType' => $postData['type'] ?? 'STANDARD'
        ];
        return $this->apiCall('/' . $locationName . '/localPosts', 'POST', $post);
    }

    public function listPosts($locationName)
    {
        return $this->apiCall('/' . $locationName . '/localPosts');
    }

    // ─── Photos ───
    public function listMedia($locationName)
    {
        return $this->apiCall('/' . $locationName . '/mediaItems');
    }

    // ─── Q&A ───
    public function listQuestions($locationName)
    {
        return $this->apiCall('/' . $locationName . '/questions');
    }

    public function answerQuestion($locationName, $questionId, $answer)
    {
        return $this->apiCall('/' . $locationName . '/questions/' . $questionId . '/answers', 'POST', [
            'text' => $answer
        ]);
    }

    // ─── Insights ───
    public function getInsights($locationName, $metric = 'VIEWS')
    {
        $endpoint = '/' . $locationName . '/insights';
        $params = '?basicRequest.metricRequests.metric=' . $metric;
        $params .= '&basicRequest.metricRequests.timeRange.startTime.year=2024&basicRequest.metricRequests.timeRange.startTime.month=1&basicRequest.metricRequests.timeRange.startTime.day=1';
        $params .= '&basicRequest.metricRequests.timeRange.endTime.year=' . date('Y') . '&basicRequest.metricRequests.timeRange.endTime.month=' . date('n') . '&basicRequest.metricRequests.timeRange.endTime.day=' . date('j');
        return $this->apiCall($endpoint . $params);
    }

    public function getReviewInsights($locationName)
    {
        return $this->apiCall('/' . $locationName . '/insights?basicRequest.metricRequests.metric=AGGREGATED_RATING&basicRequest.metricRequests.metricRequests.metric=COUNT');
    }

    // ─── Notifications ───
    public function listNotifications($locationName)
    {
        return $this->apiCall('/' . $locationName . '/notifications');
    }

    // ─── Sync with local DB ───
    public function syncReviewsToDB($pdo, $adminId, $locationName)
    {
        $reviews = $this->listReviews($locationName);
        $synced = 0;

        if (isset($reviews['reviews'])) {
            foreach ($reviews['reviews'] as $review) {
                $stmt = $pdo->prepare("
                    INSERT INTO gmb_reviews (id, admin_id, review_id, location_name, reviewer_name, rating, comment, reply, replied_at, review_time, source)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment), reply=VALUES(reply)
                ");
                $stmt->execute([
                    bin2hex(random_bytes(16)),
                    $adminId,
                    $review['reviewId'] ?? '',
                    $locationName,
                    $review['reviewer']['displayName'] ?? 'Anonymous',
                    $review['starRating'] ?? 0,
                    $review['comment'] ?? '',
                    $review['reviewReply']['comment'] ?? '',
                    $review['reviewReply']['updateTime'] ?? null,
                    $review['createTime'] ?? '',
                    'google_my_business'
                ]);
                $synced++;
            }
        }

        return ['success' => true, 'synced' => $synced];
    }
}
