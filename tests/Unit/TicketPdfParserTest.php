<?php

namespace Tests\Unit;

use App\Services\TicketPdfParser;
use Tests\TestCase;

class TicketPdfParserTest extends TestCase
{
    private TicketPdfParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new TicketPdfParser;
    }

    public function test_parses_flight_segment_without_baggage_line(): void
    {
        $text = 'Booking Reference: CLI_22494- 2818031 Agency PNR: GKVTA6 '
            .'Refund and Cancellation policies are Governed by the respective Fare Rules applicable1. '
            .'PF-734 Air Sial 11:05 ( 09 Nov ) Islamabad (ISB) Terminal - NA '
            .'13:10 ( 09 Nov ) Muscat (MCT) TermInal - NA '
            .'Status : ConFim Class : Economy () PNR : GKVTA6 '
            .'TRAVELLER NAME Mr MIRZA ATIF RAHEEM (ADT) FREQUENT FLYER - TICKET NO. 6734005596371';

        $parsed = $this->parser->parse($text);

        $this->assertSame('Mr MIRZA ATIF RAHEEM (ADT)', $parsed['fields']['passenger_name']);
        $this->assertSame('6734005596371', $parsed['fields']['ticket_number']);
        $this->assertSame('GKVTA6', $parsed['fields']['agency_pnr']);
        $this->assertCount(1, $parsed['flight_segments']);

        $segment = $parsed['flight_segments'][0];
        $this->assertSame('PF-734', $segment['flight_number']);
        $this->assertSame('Air Sial', $segment['airline']);
        $this->assertSame('11:05', $segment['departure_time']);
        $this->assertSame('09 Nov', $segment['departure_date']);
        $this->assertSame('Islamabad (ISB)', $segment['departure_location']);
        $this->assertSame('NA', $segment['departure_terminal']);
        $this->assertSame('13:10', $segment['arrival_time']);
        $this->assertSame('09 Nov', $segment['arrival_date']);
        $this->assertSame('Muscat (MCT)', $segment['arrival_location']);
        $this->assertSame('NA', $segment['arrival_terminal']);
        $this->assertSame('Confirm', $segment['status']);
        $this->assertSame('Economy', $segment['class']);
        $this->assertSame('', $segment['baggage']);
        $this->assertSame('GKVTA6', $segment['pnr']);
    }

    public function test_parses_flight_segment_with_baggage_line(): void
    {
        $text = 'PK-786 Pakistan International 08:30 ( 12 Dec ) Karachi (KHI) Terminal - 1 '
            .'10:45 ( 12 Dec ) Islamabad (ISB) Terminal - NA '
            .'Status : Confirm Class : Economy (O) Baggage : 2.0 P PNR : ABC123 '
            .'TRAVELLER NAME Mr TEST USER (ADT) FREQUENT FLYER - TICKET NO. 1234567890123';

        $segments = $this->parser->parseFlightSegments($text);

        $this->assertCount(1, $segments);
        $this->assertSame('PK-786', $segments[0]['flight_number']);
        $this->assertSame('Pakistan International', $segments[0]['airline']);
        $this->assertSame('Economy (O)', $segments[0]['class']);
        $this->assertSame('2.0 P', $segments[0]['baggage']);
        $this->assertSame('ABC123', $segments[0]['pnr']);
        $this->assertSame('Confirm', $segments[0]['status']);
    }

    public function test_parses_multiple_flight_segments(): void
    {
        $text = 'PF-734 Air Sial 11:05 ( 09 Nov ) Islamabad (ISB) Terminal - NA '
            .'13:10 ( 09 Nov ) Muscat (MCT) Terminal - NA '
            .'Status : Confirm Class : Economy PNR : GKVTA6 '
            .'PF-735 Air Sial 15:00 ( 15 Nov ) Muscat (MCT) Terminal - NA '
            .'18:20 ( 15 Nov ) Islamabad (ISB) Terminal - NA '
            .'Status : Confirm Class : Economy Baggage : 20 KG PNR : GKVTA6';

        $segments = $this->parser->parseFlightSegments($text);

        $this->assertCount(2, $segments);
        $this->assertSame('PF-734', $segments[0]['flight_number']);
        $this->assertSame('', $segments[0]['baggage']);
        $this->assertSame('PF-735', $segments[1]['flight_number']);
        $this->assertSame('20 KG', $segments[1]['baggage']);
    }

    public function test_normalises_spaced_flight_number_and_operated_by_airline(): void
    {
        $text = 'EK 2115 Emirates Operated by Flydubai 17:35 ( 25 Mar ) Sialkot (SKT) Terminal - NA '
            .'20:30 ( 25 Mar ) Dubai (DXB) Terminal - 2 '
            .'Status : Confirm Class : Economy (T) Baggage : 25.0 KG PNR : GHZMG6';

        $segments = $this->parser->parseFlightSegments($text);

        $this->assertCount(1, $segments);
        $this->assertSame('EK-2115', $segments[0]['flight_number']);
        $this->assertSame('Emirates Operated by Flydubai', $segments[0]['airline']);
        $this->assertSame('17:35', $segments[0]['departure_time']);
    }

    public function test_parses_digit_airline_code_and_terminal_without_dash(): void
    {
        // Fly Jinnah (9P) tickets often print "Terminal A" with no dash.
        $text = 'Booking Reference: CLI_22494- 2916405 Agency PNR: 4LF57Y '
            .'9P-794 Fly Jinnah 11:35 ( 22 Dec ) Islamabad (ISB) Terminal - NA '
            .'14:25 ( 22 Dec ) Abu Dhabi (AUH) Terminal A '
            .'Status : Confirm Class : Economy (E) PNR : 4LF57Y '
            .'TRAVELLER NAME Mr MOHSIN JAVED (ADT) FREQUENT FLYER - TICKET NO. 5142390563117';

        $parsed = $this->parser->parse($text);

        $this->assertSame('Mr MOHSIN JAVED (ADT)', $parsed['fields']['passenger_name']);
        $this->assertSame('5142390563117', $parsed['fields']['ticket_number']);
        $this->assertSame('4LF57Y', $parsed['fields']['agency_pnr']);
        $this->assertCount(1, $parsed['flight_segments']);

        $segment = $parsed['flight_segments'][0];
        $this->assertSame('9P-794', $segment['flight_number']);
        $this->assertSame('Fly Jinnah', $segment['airline']);
        $this->assertSame('11:35', $segment['departure_time']);
        $this->assertSame('22 Dec', $segment['departure_date']);
        $this->assertSame('Islamabad (ISB)', $segment['departure_location']);
        $this->assertSame('NA', $segment['departure_terminal']);
        $this->assertSame('14:25', $segment['arrival_time']);
        $this->assertSame('Abu Dhabi (AUH)', $segment['arrival_location']);
        $this->assertSame('A', $segment['arrival_terminal']);
        $this->assertSame('Confirm', $segment['status']);
        $this->assertSame('Economy (E)', $segment['class']);
        $this->assertSame('4LF57Y', $segment['pnr']);
    }

    public function test_parses_air_arabia_ticket_with_blank_terminals_and_multi_word_meals(): void
    {
        $text = 'FLIGHT INFORMATION PASSENGER & TICKET DETAILS EXTRAS Notice: '
            .'C06180-DIG TRAVEL AND TOURS PVT LTD RWP +923425083003 Itinerary Receipt '
            .'Below are the details of your electronic ticket. Note: All timing are local '
            .'Booking Reference: CLI_22494- 2993732 Agency PNR: 6XVCP4 '
            .'Refund and Cancellation policies are Governed by the respective Fare Rules applicable1. '
            .'G9-553 Air Arabia 18:10 ( 06 Jan ) Sialkot (SKT) Terminal '
            .'20:40 ( 06 Jan ) Sharjah (SHJ) Terminal - NA '
            .'Status : Confirm Class : Economy (E) PNR : 6XVCP4 '
            .'G9-321 Air Arabia 09:10 ( 07 Jan ) Sharjah (SHJ) Terminal - NA '
            .'13:20 ( 07 Jan ) Istanbul (IST) Terminal '
            .'Status : Confirm Class : Economy (E) PNR : 6XVCP4 '
            .'TRAVELLER NAME Mr QAISAR IQBAL (ADT) Mr HASSAN RAZA (ADT) Mr MAZHAR HUSSAIN (ADT) '
            .'FREQUENT FLYER - - - TICKET NO. 5142391339236 5142391339237 5142391339238 '
            .'PASSENGER SEGMENTS SEAT MEAL BAGGAGE '
            .'Mr QAISAR IQBAL SKT - SHJ None Seasonal Fruit Salad 20.0 KG '
            .'SHJ - IST None Halloumi Cheese Sandwich 20.0 KG '
            .'Mr HASSAN RAZA SKT - SHJ None Seasonal Fruit Salad 20.0 KG '
            .'SHJ - IST None Halloumi Cheese Sandwich 20.0 KG '
            .'Mr MAZHAR HUSSAIN SKT - SHJ None Seasonal Fruit Salad 20.0 KG '
            .'SHJ - IST None Halloumi Cheese Sandwich 20.0 KG';

        $parsed = $this->parser->parse($text);

        $this->assertSame('C06180-DIG TRAVEL AND TOURS PVT LTD RWP', $parsed['fields']['agency_name']);
        $this->assertSame('CLI_22494-2993732', $parsed['fields']['booking_reference']);
        $this->assertSame('6XVCP4', $parsed['fields']['agency_pnr']);
        $this->assertSame(
            'Mr QAISAR IQBAL (ADT) / Mr HASSAN RAZA (ADT) / Mr MAZHAR HUSSAIN (ADT)',
            $parsed['fields']['passenger_name']
        );
        $this->assertSame(
            '5142391339236 / 5142391339237 / 5142391339238',
            $parsed['fields']['ticket_number']
        );
        $this->assertSame('', $parsed['fields']['frequent_flyer']);

        $this->assertCount(2, $parsed['flight_segments']);

        $first = $parsed['flight_segments'][0];
        $this->assertSame('G9-553', $first['flight_number']);
        $this->assertSame('Air Arabia', $first['airline']);
        $this->assertSame('18:10', $first['departure_time']);
        $this->assertSame('06 Jan', $first['departure_date']);
        $this->assertSame('Sialkot (SKT)', $first['departure_location']);
        $this->assertSame('', $first['departure_terminal']);
        $this->assertSame('20:40', $first['arrival_time']);
        $this->assertSame('Sharjah (SHJ)', $first['arrival_location']);
        $this->assertSame('NA', $first['arrival_terminal']);
        $this->assertSame('Confirm', $first['status']);
        $this->assertSame('Economy (E)', $first['class']);
        $this->assertSame('6XVCP4', $first['pnr']);

        $second = $parsed['flight_segments'][1];
        $this->assertSame('G9-321', $second['flight_number']);
        $this->assertSame('Sharjah (SHJ)', $second['departure_location']);
        $this->assertSame('NA', $second['departure_terminal']);
        $this->assertSame('Istanbul (IST)', $second['arrival_location']);
        $this->assertSame('', $second['arrival_terminal']);
        $this->assertSame('09:10', $second['departure_time']);
        $this->assertSame('13:20', $second['arrival_time']);

        $this->assertCount(3, $parsed['passenger_extras']);
        $this->assertSame('Mr QAISAR IQBAL', $parsed['passenger_extras'][0]['passenger']);
        $this->assertCount(2, $parsed['passenger_extras'][0]['segments']);
        $this->assertSame('SKT - SHJ', $parsed['passenger_extras'][0]['segments'][0]['segment']);
        $this->assertSame('None', $parsed['passenger_extras'][0]['segments'][0]['seat']);
        $this->assertSame('Seasonal Fruit Salad', $parsed['passenger_extras'][0]['segments'][0]['meal']);
        $this->assertSame('20.0 KG', $parsed['passenger_extras'][0]['segments'][0]['baggage']);
        $this->assertSame('SHJ - IST', $parsed['passenger_extras'][0]['segments'][1]['segment']);
        $this->assertSame('Halloumi Cheese Sandwich', $parsed['passenger_extras'][0]['segments'][1]['meal']);
        $this->assertSame('20.0 KG', $parsed['passenger_extras'][0]['segments'][1]['baggage']);
        $this->assertSame('Mr MAZHAR HUSSAIN', $parsed['passenger_extras'][2]['passenger']);
    }

    public function test_parses_legacy_single_word_extras_rows(): void
    {
        $text = 'PASSENGER SEGMENTS SEAT MEAL BAGGAGE '
            .'Mr ALEENA IJAZ ISB - JED 11D None None JED - ISB 11A None None';

        $extras = $this->parser->parseExtras($text);

        $this->assertCount(1, $extras);
        $this->assertSame('Mr ALEENA IJAZ', $extras[0]['passenger']);
        $this->assertCount(2, $extras[0]['segments']);
        $this->assertSame('ISB - JED', $extras[0]['segments'][0]['segment']);
        $this->assertSame('11D', $extras[0]['segments'][0]['seat']);
        $this->assertSame('None', $extras[0]['segments'][0]['meal']);
        $this->assertSame('None', $extras[0]['segments'][0]['baggage']);
        $this->assertSame('JED - ISB', $extras[0]['segments'][1]['segment']);
        $this->assertSame('11A', $extras[0]['segments'][1]['seat']);
    }
}
