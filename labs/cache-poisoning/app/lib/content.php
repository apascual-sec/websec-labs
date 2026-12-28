<?php
/**
 * What the paper prints this week. All of it is made up: Tidewick and Ossendale are not on any map.
 */
declare(strict_types=1);

function stories(): array
{
    return [
        ['slug' => 'harbour-dredging', 'section' => 'coast', 'kicker' => 'Harbour', 'title' => 'Dredging starts Monday, a month late',
         'standfirst' => 'The dredger that was promised for the first week of the month arrives on Sunday night’s tide, the harbour board says.',
         'body' => ['The channel has lost close to a metre since the winter storms, and two of the larger boats have been landing their catch at Ormsby rather than risk the bar at low water.',
                    'Work will run for nine days, weather allowing. The board asks owners of moorings on the east wall to move before Sunday evening, and promises that this time the letter with the dates went to the right addresses.',
                    'The fish quay stays open throughout. The slipway does not.'],
         'by' => 'Nell Dunmore', 'day' => 'Thursday'],
        ['slug' => 'lifeboat-raffle', 'section' => 'coast', 'kicker' => 'Lifeboat', 'title' => 'Raffle sells out before anybody finds the drum',
         'standfirst' => 'Twelve hundred tickets went in four days. The drum they are drawn from has not been seen since the last raffle.',
         'body' => ['The crew think it was lent to the bowls club. The bowls club think it went back in March.',
                    'If it has not turned up by Saturday the draw will be made from the coxswain’s sou’wester, which holds about nine hundred tickets if they are folded twice.'],
         'by' => 'Sam Arkwright', 'day' => 'Thursday'],
        ['slug' => 'seal-pup', 'section' => 'coast', 'kicker' => 'Ferry', 'title' => 'Seal pup on the slipway holds up the Friday boat',
         'standfirst' => 'The 7.40 left at ten past nine, after the pup had finished whatever it was doing.',
         'body' => ['Nobody is allowed to move a seal, and nobody tried. Passengers were given tea in the waiting room and, by all accounts, a very good view.',
                    'The wildlife warden says pups rest on the slip most Novembers and asks dog owners to use the path behind the sheds until the end of the month.'],
         'by' => 'Nell Dunmore', 'day' => 'Friday'],
        ['slug' => 'chip-shop', 'section' => 'coast', 'kicker' => 'Quay Street', 'title' => 'Chip shop wins back its licence, and its queue',
         'standfirst' => 'The Fryer’s Rest reopened on Tuesday after six weeks. By half past five the queue had reached the chemist.',
         'body' => ['The council’s objection was to the extractor, which now points at the sea instead of at number fourteen.',
                    'Mushy peas are back. The curry sauce, the owner says, is under review.'],
         'by' => 'Sam Arkwright', 'day' => 'Tuesday'],
        ['slug' => 'lighthouse-open-day', 'section' => 'coast', 'kicker' => 'Lighthouse', 'title' => 'Open day moves indoors, which is to say into the lighthouse',
         'standfirst' => 'With a gale forecast for Sunday the stalls will be on the ground floor and the stairs will be one way.',
         'body' => ['Forty people at a time, the keeper’s society says, and no pushchairs above the second landing.',
                    'The lamp will be lit at four for anybody who has never seen it done.'],
         'by' => 'Ivo Marsh', 'day' => 'Wednesday'],
        ['slug' => 'bus-timetable', 'section' => 'valley', 'kicker' => 'Buses', 'title' => 'Ossendale timetable changes again from the 12th',
         'standfirst' => 'The 44 gains an early run for the college and loses the one after the pub closes.',
         'body' => ['The operator says the last bus carried an average of three people, two of whom were the same two people.',
                    'Printed timetables are at the library and the post office. The stop at Mill Lane moves twenty yards uphill, to where the shelter already is.'],
         'by' => 'Ivo Marsh', 'day' => 'Monday'],
        ['slug' => 'school-play', 'section' => 'valley', 'kicker' => 'Schools', 'title' => 'School play needs a horse, front half only',
         'standfirst' => 'Ossendale Primary has the back half, in good order, from the 2019 production.',
         'body' => ['Anybody with half a horse, or the patience to make one, is asked to ring the school office before the end of term.',
                    'The play is in the last week of the month. The horse has four lines.'],
         'by' => 'Tess Holloway', 'day' => 'Wednesday'],
        ['slug' => 'mill-bridge', 'section' => 'valley', 'kicker' => 'Roads', 'title' => 'Mill bridge to close for three nights',
         'standfirst' => 'Resurfacing between eight in the evening and six in the morning from Tuesday. The diversion adds eleven miles.',
         'body' => ['Walkers and cyclists can still cross. The milk lorry cannot, and will come the other way round, an hour later.',
                    'The council says the work was due in the summer and that it knows.'],
         'by' => 'Tess Holloway', 'day' => 'Tuesday'],
        ['slug' => 'scarecrow-ban', 'section' => 'valley', 'kicker' => 'Allotments', 'title' => 'Society votes down the scarecrow ban',
         'standfirst' => 'By nineteen votes to seven, scarecrows stay, provided they are not, in the words of the motion, of anybody.',
         'body' => ['The proposal followed last year’s likeness of the treasurer, which the treasurer did not think was a likeness.',
                    'A second motion, on the height of sunflowers, was held over to the spring.'],
         'by' => 'Ivo Marsh', 'day' => 'Monday'],
    ];
}

function classifieds(): array
{
    return [
        ['For sale', 'Clinker dinghy, 11 ft, sound but thirsty. Oars and a bailer. Offers to the net loft, Quay Street.'],
        ['For sale', 'Half a pantomime horse (back). Seen at Ossendale Primary. Would suit a front.'],
        ['Wanted', 'Raffle drum, or news of one. The lifeboat station, any time.'],
        ['Wanted', 'Lift to the college on weekdays until the 12th, when the bus starts. Mill Lane.'],
        ['Services', 'Chimneys swept, cowls fitted, starlings discouraged. Ask for Dev at the Anchor.'],
        ['Services', 'Lessons in knots, splices and whippings. Thursdays, the sail store. Bring your own rope.'],
        ['Lost', 'One sou’wester, yellow, sentimental value. Last seen full of raffle tickets.'],
        ['Notices', 'The east wall moorings must be clear by Sunday evening for the dredger. Harbour board.'],
    ];
}

/** High and low water for the next seven days, the same all week: the table is printed on Thursday. */
function tides(): array
{
    $days  = ['Thu', 'Fri', 'Sat', 'Sun', 'Mon', 'Tue', 'Wed'];
    $table = [];
    foreach ($days as $index => $day) {
        $high = 5 * 60 + 12 + $index * 49;
        $table[] = ['day' => $day, 'high' => sprintf('%02d:%02d', intdiv($high, 60) % 24, $high % 60), 'metres' => round(4.6 - $index * 0.2, 1),
                    'low' => sprintf('%02d:%02d', intdiv($high + 373, 60) % 24, ($high + 373) % 60)];
    }
    return $table;
}

function forecasts(): array
{
    return [
        'coast'  => [['Thursday', 'South-westerly, fresh. Showers after noon.', 11], ['Friday', 'Gale by evening. Stay off the east wall.', 10], ['Saturday', 'Easing. Bright spells and a heavy sea.', 9]],
        'valley' => [['Thursday', 'Mist until ten, then dry.', 9], ['Friday', 'Rain from the west by four.', 8], ['Saturday', 'Cold and clear. Frost in the hollows.', 5]],
    ];
}

/** This week's crossword: a five by five grid. '#' is a black square. */
function crossword(): array
{
    return [
        'grid'  => ['TIDES', 'A#W#U', 'CREEL', 'K#L#K', 'SALTY'],
        'clues' => [
            'Across' => ['1 They wait for no one (5)', '4 A basket for the catch (5)', '5 Like the air on the quay, and the chips (5)'],
            'Down'   => ['1 What a boat does into the wind (5)', '2 To live somewhere, or on something (5)', '3 What the 7.40 passengers were not, thanks to the tea (5)'],
        ],
    ];
}
