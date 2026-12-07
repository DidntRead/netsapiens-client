<?php

use Didntread\NetSapiens\Client;
use Didntread\NetSapiens\Data\AgentResource;
use Didntread\NetSapiens\Data\CallQueueResource;
use Didntread\NetSapiens\Data\Deserialize;
use Didntread\NetSapiens\Data\DialRuleResource;
use Didntread\NetSapiens\Data\MOHResource;
use Didntread\NetSapiens\Data\PhoneResource;
use Didntread\NetSapiens\Data\TimeFrameResource;
use Didntread\NetSapiens\Data\UserResource;
use Didntread\NetSapiens\Data\VoicemailGreetingResource;
use Didntread\NetSapiens\Enum\CallQueueType;
use Didntread\NetSapiens\Enum\DialRuleApplication;
use Didntread\NetSapiens\Enum\FileSource;
use Didntread\NetSapiens\Enum\TimeFrameType;
use Didntread\NetSapiens\Enum\UserScope;
use PHPUnit\Framework\TestCase;

/**
 * Payloads shaped like NetSapiens 45 responses, which renamed and dropped keys the resources read.
 */
class ResourceDeserializationTest extends TestCase
{
    private const USER_KEYS = [
        'account-status', 'active-calls-total-current', 'area-code', 'call-recordings-hide-from-others-enabled',
        'call-screening-enabled', 'caller-id-name', 'caller-id-number', 'caller-id-number-emergency', 'created-datetime',
        'department', 'dial-plan', 'dial-policy', 'directory-name-visible-in-list-enabled',
        'directory-override-order-duplicate-dtmf-mapping', 'domain', 'email',
        'email-send-alert-data-storage-limit-reached-enabled', 'email-send-alert-new-missed-call-enabled',
        'email-send-alert-new-voicemail-behavior', 'email-send-alert-new-voicemail-cc-list-csv',
        'email-send-alert-new-voicemail-enabled', 'emergency-address-id', 'language-token', 'last-modified-datetime',
        'limits-max-active-calls-total', 'limits-max-data-storage-kilobytes', 'login-username',
        'music-on-hold-comfort-message-repeat-interval-seconds', 'music-on-hold-randomized-enabled', 'name-first-name',
        'name-last-name', 'phone-numbers-to-allow-enabled', 'phone-numbers-to-reject-enabled', 'privacy',
        'reject-anonymous-calls-enabled', 'ring-no-answer-timeout-seconds', 'service-code', 'site', 'status-message',
        'time-zone', 'user', 'user-presence-status', 'user-scope', 'voicemail-enabled', 'voicemail-login-pin',
        'voicemail-playback-announce-caller-id', 'voicemail-playback-announce-date-time-received',
        'voicemail-playback-sort-newest-to-oldest', 'voicemail-receive-broadcast-enabled',
        'voicemail-transcription-enabled', 'voicemail-user-control-enabled',
    ];

    private const CALL_QUEUE_KEYS = [
        'active-queued-calls-total-current', 'callqueue', 'callqueue-agent-auto-logout-after-missed',
        'callqueue-agent-dispatch-timeout-seconds', 'callqueue-calculate-statistics', 'callqueue-count-agents-available',
        'callqueue-count-agents-total', 'callqueue-debug', 'callqueue-force-full-intro-playback',
        'callqueue-max-callback-queueing-hours', 'callqueue-max-current-callers-to-accept-new-callers',
        'callqueue-max-wait-timeout-minutes', 'callqueue-require-available-agents-to-accept-new-callers',
        'callqueue-sms-enable', 'callqueue-source-match', 'description', 'domain',
    ];

    private const AGENT_KEYS = [
        'active-calls-total-current', 'callqueue', 'callqueue-agent-answer-confirmation-enabled',
        'callqueue-agent-availability-for-dispatch', 'callqueue-agent-availability-type',
        'callqueue-agent-dispatch-queue-priority-ordinal', 'callqueue-agent-entry-type',
        'callqueue-agent-has-registered-devices', 'callqueue-agent-id', 'callqueue-agent-max-concurrent-sms-conversations',
        'callqueue-agent-wrap-up-allowance-seconds', 'domain', 'last-callqueue-dispatch-datetime',
        'last-modified-datetime', 'limits-max-active-calls-total', 'ordinal-order',
    ];

    private const FILE_KEYS = [
        'created-datetime', 'file-access-url', 'file-duration-seconds', 'file-script-text', 'file-size-kilobytes',
        'filename', 'ordinal-order', 'recorded-datetime', 'text-to-speech-language', 'text-to-speech-voice-id',
    ];

    private const DIAL_RULE_KEYS = [
        'dial-rule-description', 'dial-rule-dial-plan', 'dial-rule-matching-day-of-week', 'dial-rule-matching-end-date',
        'dial-rule-matching-from-uri', 'dial-rule-matching-start-date', 'dial-rule-matching-to-uri', 'dial-rule-parameter',
        'dial-rule-translation-destination-host', 'dial-rule-translation-destination-scheme',
        'dial-rule-translation-destination-user', 'dial-rule-translation-source-host', 'dial-rule-translation-source-name',
        'dial-rule-translation-source-scheme', 'dial-rule-translation-source-user', 'dialrule', 'domain', 'enabled',
    ];

    private const PHONE_KEYS = [
        'created-datetime', 'device-models-brand-and-model', 'device-models-overrides-blob',
        'device-provisioning-last-retrieved-datetime', 'device-provisioning-mac-address', 'device-provisioning-password',
        'device-provisioning-registration-core-server', 'device-provisioning-sip-transport-protocol',
        'device-provisioning-sip-uri-1', 'device-provisioning-sip-uri-2', 'device-provisioning-sip-uri-3',
        'device-provisioning-sip-uri-4', 'device-provisioning-sip-uri-5', 'device-provisioning-sip-uri-6',
        'device-provisioning-sip-uri-7', 'device-provisioning-sip-uri-8', 'device-provisioning-username',
        'device-sip-registration-expires-datetime', 'device-sip-registration-state', 'domain', 'global-one-time-pass',
        'notes', 'reseller',
    ];

    private Client $client;

    protected function setUp(): void
    {
        // The resources only hold on to the client, skip the constructor so no authentication happens
        $this->client = (new ReflectionClass(Client::class))->newInstanceWithoutConstructor();

        // A missing key must fail the test rather than pass as null
        set_error_handler(function (int $no, string $message) {
            throw new ErrorException($message, 0, $no);
        });
    }

    protected function tearDown(): void
    {
        restore_error_handler();
    }

    /**
     * Fills every key with a value of the right shape, so a test only spells out what it is about.
     */
    private function payload(array $keys, array $overrides = []): array
    {
        $payload = [];
        foreach ($keys as $key) {
            $payload[$key] = match (true) {
                str_ends_with($key, 'datetime') => '2026-01-01T00:00:00+00:00',
                str_ends_with($key, 'enabled') || in_array($key, ['privacy', 'enabled'], true) || str_starts_with($key, 'callqueue-') && !str_contains($key, 'seconds') => 'no',
                default => 'value',
            };
        }

        return array_merge($payload, $overrides);
    }

    public function test_bool_reads_missing_values_as_false(): void
    {
        $this->assertFalse(Deserialize::bool(null));
        $this->assertFalse(Deserialize::bool('no'));
        $this->assertTrue(Deserialize::bool('yes'));
    }

    public function test_user_reads_netsapiens_45_payload(): void
    {
        $user = new UserResource($this->client, $this->payload(self::USER_KEYS, [
            'user-scope' => 'Basic User',
            'directory-announce-in-dial-by-name-enabled' => 'yes',
        ]));

        $this->assertSame(UserScope::BasicUser, $user->user_scope);
        $this->assertTrue($user->directory_announce_in_dial_by_name_enabled);
        $this->assertTrue($user->directory_annouce_in_dial_by_name_enabled);
        $this->assertNull($user->directory_name_number_dtmf_mapping);
        $this->assertNull($user->voicemail_greeting_index);
    }

    public function test_user_reads_misspelled_announce_key_of_older_versions(): void
    {
        $user = new UserResource($this->client, $this->payload(self::USER_KEYS, [
            'user-scope' => 'Basic User',
            'directory-annouce-in-dial-by-name-enabled' => 'yes',
            'directory-name-number-dtmf-mapping' => '123',
            'voicemail-greeting-index' => 2,
        ]));

        $this->assertTrue($user->directory_announce_in_dial_by_name_enabled);
        $this->assertSame('123', $user->directory_name_number_dtmf_mapping);
        $this->assertSame(2, $user->voicemail_greeting_index);
    }

    public function test_call_queue_reads_netsapiens_45_payload(): void
    {
        $queue = new CallQueueResource($this->client, $this->payload(self::CALL_QUEUE_KEYS, [
            'callqueue-dispatch-type' => '-',
            'callqueue-max-current-wait-to-accept-new-callers-seconds' => 30,
            'subscriber_group' => 'group',
        ]));

        $this->assertNull($queue->callqueue_dispatch_type);
        $this->assertSame(30, $queue->callqueue_max_current_wait_to_accept_new_callers_seconds);
        $this->assertSame(30, $queue->callqueue_max_current_wait_to_accepts_new_callers_seconds);
        $this->assertSame('group', $queue->subscriber_group);
        $this->assertNull($queue->callqueue_sim_ring_1st_round);
        $this->assertNull($queue->site);
    }

    public function test_call_queue_reads_older_keys(): void
    {
        $queue = new CallQueueResource($this->client, $this->payload(self::CALL_QUEUE_KEYS, [
            'callqueue-dispatch-type' => 'Ring All',
            'callqueue-max-current-wait-to-accepts-new-callers-seconds' => 30,
            'subscriber-group' => 'group',
            'callqueue-sim-ring-1st-round' => 2,
        ]));

        $this->assertSame(CallQueueType::RingAll, $queue->callqueue_dispatch_type);
        $this->assertSame(30, $queue->callqueue_max_current_wait_to_accept_new_callers_seconds);
        $this->assertSame('group', $queue->subscriber_group);
        $this->assertSame(2, $queue->callqueue_sim_ring_1st_round);
    }

    public function test_agent_reads_netsapiens_45_user_agent(): void
    {
        $agent = new AgentResource($this->client, $this->payload(self::AGENT_KEYS, [
            'callqueue-agent-id' => '100@example',
            'callqueue' => '600',
            'domain' => 'example',
            'callqueue-agent-availability-type' => 'automatic',
            'auto_ans' => 'yes',
            'sub_scope' => 'Basic User',
            'sub_site' => 'main',
            'name-full-name' => 'Front Desk',
        ]));

        $this->assertSame('100@example', $agent->getId());
        $this->assertTrue($agent->auto_ans);
        $this->assertSame(UserScope::BasicUser, $agent->sub_scope);
        $this->assertSame('main', $agent->sub_site);
        $this->assertSame('Front Desk', $agent->name_full_name);
    }

    public function test_agent_reads_device_agent_without_user_keys(): void
    {
        $agent = new AgentResource($this->client, $this->payload(self::AGENT_KEYS, [
            'callqueue-agent-availability-type' => 'offnet-automatic',
            'auto_ans' => 'no',
        ]));

        $this->assertNull($agent->sub_scope);
        $this->assertNull($agent->login_username);
        $this->assertNull($agent->name_full_name);
        $this->assertFalse($agent->auto_ans);
    }

    public function test_time_frame_reads_holiday_type(): void
    {
        $frame = new TimeFrameResource($this->client, [
            'user' => '*',
            'domain' => 'example',
            'timeframe-id' => 'abc',
            'timeframe-name' => 'Holiday',
            'timeframe-type' => 'holiday',
            'timeframe-holiday-array' => [['timeframe-holiday-name' => 'Christmas Day']],
        ]);

        $this->assertSame(TimeFrameType::Holidays, $frame->timeframe_type);
        $this->assertSame('Christmas Day', $frame->timeframe_holiday_array[0]['timeframe-holiday-name']);
        $this->assertSame([], $frame->timeframe_specific_dates_array);
    }

    public function test_greeting_with_empty_file_source_is_unknown(): void
    {
        $greeting = new VoicemailGreetingResource($this->client, $this->payload(self::FILE_KEYS, ['file-source' => '']));
        $tts = new VoicemailGreetingResource($this->client, $this->payload(self::FILE_KEYS, ['file-source' => 'tts']));

        $this->assertSame(FileSource::Unknown, $greeting->file_source);
        $this->assertSame(FileSource::TextToSpeech, $tts->file_source);
    }

    public function test_music_on_hold_reads_file_source(): void
    {
        $empty = new MOHResource($this->client, $this->payload(self::FILE_KEYS, ['file-source' => '']));
        $upload = new MOHResource($this->client, $this->payload(self::FILE_KEYS, ['file-source' => 'upload']));

        $this->assertSame(FileSource::Unknown, $empty->file_source);
        $this->assertSame(FileSource::Upload, $upload->file_source);
    }

    public function test_dial_rule_reads_cloud_pbx_application_without_times(): void
    {
        $rule = new DialRuleResource($this->client, $this->payload(self::DIAL_RULE_KEYS, [
            'dial-rule-application' => '<Cloud PBX Features>',
        ]));
        $unknown = new DialRuleResource($this->client, $this->payload(self::DIAL_RULE_KEYS, [
            'dial-rule-application' => 'something-new',
        ]));

        $this->assertSame(DialRuleApplication::CloudPbxFeatures, $rule->dial_rule_application);
        $this->assertNull($rule->dial_rule_matching_start_time);
        $this->assertNull($unknown->dial_rule_application);
    }

    public function test_phone_falls_back_to_provisioning_mac_address(): void
    {
        $phone = new PhoneResource($this->client, $this->payload(self::PHONE_KEYS, [
            'device-provisioning-mac-address' => '001122334455',
        ]));

        $this->assertSame('001122334455', $phone->getId());
        $this->assertSame('001122334455', $phone->mac);
        $this->assertNull($phone->dir_inc);
        $this->assertNull($phone->last_modified_datetime);
    }
}
