(
    'Solo: A Star Wars Story', 'Han Solo: A Star Wars Story', 'Solo',
    'Rogue One: A Star Wars Story', 'Rogue One',
    'Star Wars Battlefron II', 'Star Wars Battlefront II', 'Battlefront II',
    'Jedi Fallen Order',
    'Star Wars Resistance', 'Resistance',
    'Star Wars: A New Hope', 'A New Hope',
    'Star Wars: Attack of the Clones', 'Attack of the Clones',
    'Star Wars: Rebels', 'Rebels', 'Star Wars Rebels',
    'Star Wars: Return of the Jedi', 'Return of the Jedi',
    'Star Wars: Revenge of the Sith', 'Revenge of the Sith',
    'Star Wars: The Bad Batch', 'The Bad Batch',
    'Star Wars: The Clone Wars', 'The Clone Wars', 'Clone Wars',
    'Star Wars: The Empire Strikes Back', 'The Empire Strikes Back', 'Empire Strikes Back',
    'Star Wars: The Force Awakens', 'The Force Awakens', 'Force Awakens',
    'Star Wars: The Last Jedi', 'The Last Jedi',
    'Star Wars: The Phantom Menace', 'The Phantom Menace',
    'Star Wars: The Rise of Skywalker', 'The Rise of Skywalker', 'Star Wars: The Rise of Skywalker', 'Star Wars: Rise of Skywalker',
    'The Mandalorian', '"The Mandalorian, Season 1"', '"The Mandalorian, Season 2"', 'The Mandalorian Season 2', 'The Mandalorian Season 1', 'The Mandalorian, Season 1', 'The Mandalorian, Season 2',
    'Forces of Destiny'
)

WHEN card_subjects.card_title IN ('Solo: A Star Wars Story', 'Han Solo: A Star Wars Story', 'Solo') THEN 'Solo: A Star Wars Story'
WHEN card_subjects.card_title IN ('Rogue One: A Star Wars Story', 'Rogue One') THEN 'Rogue One: A Star Wars Story'
WHEN card_subjects.card_title IN ('Star Wars Battlefron II', 'Star Wars Battlefront II', 'Battlefront II') THEN 'Star Wars Battlefront II'
WHEN card_subjects.card_title IN ('Jedi Fallen Order') THEN 'Jedi Fallen Order'
WHEN card_subjects.card_title IN ('Star Wars Resistance', 'Resistance') THEN 'Star Wars Resistance'
WHEN card_subjects.card_title IN ('Star Wars: A New Hope', 'A New Hope') THEN 'Star Wars: A New Hope'
WHEN card_subjects.card_title IN ('Star Wars: Attack of the Clones', 'Attack of the Clones') THEN 'Star Wars: Attack of the Clones'
WHEN card_subjects.card_title IN ('Star Wars: Rebels', 'Rebels', 'Star Wars Rebels') THEN 'Star Wars: Rebels'
WHEN card_subjects.card_title IN ('Star Wars: Return of the Jedi', 'Return of the Jedi') THEN 'Star Wars: Return of the Jedi'
WHEN card_subjects.card_title IN ('Star Wars: Revenge of the Sith', 'Revenge of the Sith') THEN 'Star Wars: Revenge of the Sith'
WHEN card_subjects.card_title IN ('Star Wars: The Bad Batch', 'The Bad Batch') THEN 'Star Wars: The Bad Batch'
WHEN card_subjects.card_title IN ('Star Wars: The Clone Wars', 'The Clone Wars', 'Clone Wars') THEN 'Star Wars: The Clone Wars'
WHEN card_subjects.card_title IN ('Star Wars: The Empire Strikes Back', 'The Empire Strikes Back', 'Empire Strikes Back') THEN 'Star Wars: The Empire Strikes Back'
WHEN card_subjects.card_title IN ('Star Wars: The Force Awakens', 'The Force Awakens', 'Force Awakens') THEN 'Star Wars: The Force Awakens'
WHEN card_subjects.card_title IN ('Star Wars: The Last Jedi', 'The Last Jedi') THEN 'Star Wars: The Last Jedi'
WHEN card_subjects.card_title IN ('Star Wars: The Phantom Menace', 'The Phantom Menace') THEN 'Star Wars: The Phantom Menace'
WHEN card_subjects.card_title IN ('Star Wars: The Rise of Skywalker', 'The Rise of Skywalker', 'Star Wars: Rise of Skywalker') THEN 'Star Wars: The Rise of Skywalker'
WHEN card_subjects.card_title IN ('The Mandalorian', '"The Mandalorian, Season 1"', '"The Mandalorian, Season 2"', 'The Mandalorian Season 2', 'The Mandalorian Season 1', 'The Mandalorian, Season 1', 'The Mandalorian, Season 2') THEN 'The Mandalorian'
WHEN card_subjects.card_title IN ('Forces of Destiny') THEN 'Forces of Destiny'