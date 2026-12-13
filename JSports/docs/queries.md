#Query to identify team rosters with players greater than 'n'
select d.name, d.agegroup, t.name, count(*) as playercnt
from jos2823_jsports_rosters r, jos2823_jsports_teams t, jos2823_jsports_map m, jos2823_jsports_divisions d
where m.programid = 37
and r.programid = m.programid
and r.teamid = t.id
and t.id = m.teamid
and m.divisionid = d.id
and r.classification = 'P'
group by d.name, d.agegroup, t.name
having playercnt > 18;


#Query to identify top 3 teams in a division
WITH standings_data AS (
  SELECT 
    programid, 
    divisionid, 
    teamid,
    points,
    ROW_NUMBER() OVER (
      PARTITION BY programid, divisionid
      ORDER BY 
        programid, divisionid, points DESC
    ) row_num 
  FROM 
    jos2823_jsports_past_standings
  where programid = 35
) 
SELECT 
    programid,
    divisionid,
    teamid,
    points, row_num
FROM 
  standings_data 
WHERE 
  row_num <= 3
order by programid, divisionid, points desc;

# Identify if a team is ACTIVE
SELECT * FROM `jos2823_jsports_teams` 
WHERE id in (select teamid from jos2823_jsports_map m, jos2823_jsports_programs p where m.programid = p.id and p.status = 'A' and m.published = 1);

# Locate players who may be on multiple rosters
select d.name, d.agegroup, t.name, lastname, firstname,  soundex(concat(lastname,firstname)) as soundex 
from xkrji_jsports_rosters r, xkrji_jsports_teams t, xkrji_jsports_map m, xkrji_jsports_divisions d
where m.programid = 33
and r.programid = m.programid
and r.teamid = t.id
and t.id = m.teamid
and m.divisionid = d.id
order by lastname, firstname;



select d.agegroup,lastname, firstname, d.name,  t.name,   soundex(concat(lastname,firstname)) as soundex, count(soundex(concat(lastname,firstname))) as cnt1
from jos2823_jsports_rosters r, jos2823_jsports_teams t, jos2823_jsports_map m, jos2823_jsports_divisions d
where m.programid = 35
and r.programid = m.programid
and r.teamid = t.id
and t.id = m.teamid
and m.divisionid = d.id
group by d.agegroup, soundex
having cnt1 > 1
order by d.agegroup, soundex, lastname, firstname;


# Query to get coaches/admins emails for updating newsletter list.
SELECT a.* FROM `jos2823_jsports_rosters` a, jos2823_jsports_programs b
WHERE a.programid = b.id and length(email) > 0 and programid = 35 and b.status = 'A';


# Registrations
select teamname, grouping, name as 'coach name', address, city, email, phone, cellphone, registeredby, skilllevel, if (playoffs=1,'Yes','No') as "Playoffs"
from jos2823_jsports_registrations
where published = 0 and programid= 35
order by grouping, name;

# Identify teams with no contact person

select t.* 
from jos2823_jsports_teams t 
where id IN (select teamid from jos2823_jsports_map where programid = 39)
and t.ownerid < 1
and id not in (select teamid from jos2823_jsports_rosters where userid > 0 and programid = 39)



insert into xkrji_jsports_past_standings
	(id, programid, divisionid, position,teamid, teamname, headcoach,
	wins, losses, ties, gamesplayed, points, runsscored, runsallowed)
select 0, season, division_id, position, team_id, teamname, headcoach,
	wins, losses, ties, wins+losses+ties, points, runs_scored, runs_allowed
from joom_jleague_temp_standings


#Teams with NO roster
select t.id, t.name, t.contactname 
from jos2823_jsports_teams t, jos2823_jsports_map m 
where t.id= m.teamid
and m.programid = 33
and m.published = 1
and t.id not in (
select teamid
from jos2823_jsports_rosters
where programid = 33
and classification = 'P'
group by teamid
    );


#Teams with NO HOME GAME
select t.id, t.name, t.contactname 
from jos2823_jsports_teams t, jos2823_jsports_map m 
where t.id= m.teamid
and m.programid = 33
and m.published = 1
and t.id not in (
select hometeamid
from jos2823_jsports_games
where programid = 33
group by teamid
    );

    
#Average Run Differential by Division
select temp1.programid, temp1.divisionid, d.name, avg(rundiff)
from (select programid, divisionid, abs(hometeamscore - awayteamscore) as rundiff from jos2823_jsports_games
	where programid = 33 and leaguegame = 1 and gamestatus = 'C'
      ) as temp1, jos2823_jsports_divisions as d
where temp1.divisionid = d.id 
group by programid, divisionid;

#Duplicate Completed Games
select divisionid, d.name, t.name, gamedate, hometeamid, awayteamid, hometeamscore, awayteamscore ,count(*) total_game 
from jos2823_jsports_games g, jos2823_jsports_divisions d, jos2823_jsports_teams t
where g.programid = 33 and gamestatus = 'C' and divisionid = d.id and hometeamid = t.id
group by divisionid, gamedate, hometeamid, awayteamid, hometeamscore, awayteamscore
having total_game > 1;






SELECT id, name, gamedate, gamestatus, hometeamid, hometeamscore, awayteamid, awayteamscore, hometeampoints, awayteampoints, leaguegame 
FROM `jos2823_jsports_games` 
WHERE (hometeamid = 1033) 
and hometeamscore > awayteamscore
and hometeampoints = 0
and programid = 33
and gamestatus in ('C');


SELECT id, name, gamedate, gamestatus, hometeamid, hometeamscore, awayteamid, awayteamscore, hometeampoints, awayteampoints, leaguegame 
FROM `jos2823_jsports_games` 
WHERE (awayteamid = 1033) 
and awayteamscore > hometeamscore
and awayteampoints = 0
and programid = 33
and gamestatus in ('C');


#Idenitfy teams where the points don't match the wins + ties
SELECT * FROM `jos2823_jsports_standings` where points <> (wins*2 + ties * 1);



select divisionid, d.name as divname, teamname, headcoach, wins, losses, ties, points, gamesplayed, winpct, runsscored, runsallowed
from jos2823_jsports_standings s, jos2823_jsports_divisions d
where divisionid = d.id
order by d.ordering, divname, points desc, runsallowed asc, runsscored desc, gamesplayed desc


#list teams who do not have an owner but their contact email matches an email in the users table.
SELECT
    t.id           AS team_id,
    t.name         AS team_name,
    t.contactname,
    t.contactemail,
    t.ownerid,
    u.id           AS user_id,
    u.username,
    u.name         AS user_name
FROM jos2823_jsports_teams AS t
INNER JOIN jos2823_users AS u
    ON TRIM(t.contactemail) = TRIM(u.email)
WHERE t.ownerid = 0
  AND EXISTS (
        SELECT 1
        FROM jos2823_jsports_map AS m
        WHERE m.teamid = t.id
          AND m.programid = 39
      )
ORDER BY t.name;


#list team owners with accounts that are not activated
SELECT
    u.id        AS user_id,
    u.username,
    u.name      AS user_name,
    u.email,
    u.block,
    u.activation,
    CASE
        WHEN u.activation NOT IN ('', '0') THEN 'Not activated'
        WHEN u.block = 1                   THEN 'Blocked'
    END         AS account_status,
    u.registerDate,
    u.lastvisitDate,
    COUNT(DISTINCT t.id)                                         AS team_count,
    GROUP_CONCAT(DISTINCT t.name ORDER BY t.name SEPARATOR ', ') AS teams
FROM jos2823_users AS u
INNER JOIN jos2823_jsports_teams AS t
    ON t.ownerid = u.id
INNER JOIN jos2823_jsports_map AS m
    ON m.teamid = t.id
   AND m.programid = 39
WHERE u.block = 1
   OR u.activation NOT IN ('', '0')
GROUP BY u.id, u.username, u.name, u.email, u.block, u.activation,
         u.registerDate, u.lastvisitDate
ORDER BY account_status, u.name;

#Update the team owner with userid where emails match
UPDATE jos2823_jsports_teams AS t
INNER JOIN jos2823_users AS u
    ON TRIM(t.contactemail) = TRIM(u.email)
SET t.ownerid = u.id
WHERE t.ownerid = 0
  AND EXISTS (
        SELECT 1
        FROM jos2823_jsports_map AS m
        WHERE m.teamid = t.id
          AND m.programid = 39
      );

    
#List of teams that have no owners    
SELECT
    t.id           AS team_id,
    t.name         AS team_name,
    t.contactname,
    t.contactemail,
    t.contactphone,
    t.ownerid
FROM jos2823_jsports_teams AS t
WHERE COALESCE(t.ownerid, 0) = 0
  AND EXISTS (
        SELECT 1
        FROM jos2823_jsports_map AS m
        WHERE m.teamid = t.id
          AND m.programid = 39
          AND m.published = 1
      )
ORDER BY t.name;    


#list count of teams by division with a total by AGE GROUP
SELECT
    CASE WHEN x.agegroup IS NULL THEN 'GRAND TOTAL' ELSE x.agegroup END AS agegroup,
    CASE
        WHEN x.agegroup IS NULL      THEN ''
        WHEN x.divisionname IS NULL  THEN '-- Age group total --'
        ELSE x.divisionname
    END AS division,
    x.team_count
FROM (
    SELECT
        c.agegroup,
        c.name               AS divisionname,
        COUNT(DISTINCT a.id) AS team_count
    FROM jos2823_jsports_teams     AS a
    INNER JOIN jos2823_jsports_map       AS b ON b.teamid = a.id
    INNER JOIN jos2823_jsports_divisions AS c ON c.id     = b.divisionid
    WHERE a.published IN (0, 1)
      AND b.published = 1
      AND b.programid = @programid
    GROUP BY c.agegroup, c.name WITH ROLLUP
) AS x;


#shows record history of teams within an assigned division
SET @programid  = 39;
SET @divisionid = NULL;   -- e.g. 12 for one division, or NULL for all

SELECT
    c.name          AS current_division,
    a.id            AS team_id,
    a.name          AS team_name,
    h.programid     AS hist_programid,
    h.programname   AS hist_program,
    h.divisionname  AS hist_division,
    h.wins,
    h.losses,
    h.ties,
    ROUND(h.wins / NULLIF(h.wins + h.losses + h.ties, 0), 3) AS win_pct,
    h.points,
    h.runsscored,
    h.runsallowed,
    (h.runsscored - h.runsallowed) AS run_diff
FROM jos2823_jsports_teams     AS a
INNER JOIN jos2823_jsports_map       AS b ON b.teamid = a.id
INNER JOIN jos2823_jsports_divisions AS c ON c.id     = b.divisionid
LEFT JOIN  jos2823_jsports_recordhistory AS h ON h.teamid = a.id
WHERE a.published IN (0, 1)
  AND b.published = 1
  AND b.programid = @programid
  AND (@divisionid IS NULL OR b.divisionid = @divisionid)
ORDER BY c.ordering, c.name, a.name, h.programid DESC;


#Team statistics by program including run differential and run diff pre game
SET @teamid = 123;

SELECT
    p.id                                   AS programid,
    p.name                                 AS program,
    COUNT(*)                               AS gp,
    SUM(t.rf > t.ra)                       AS wins,
    SUM(t.rf < t.ra)                       AS losses,
    SUM(t.rf = t.ra)                       AS ties,
    CONCAT(SUM(t.rf > t.ra), '-', SUM(t.rf < t.ra), '-', SUM(t.rf = t.ra)) AS record,
    ROUND(SUM(t.rf > t.ra) / COUNT(*), 3)  AS win_pct,
    SUM(t.rf)                              AS runs_scored,
    SUM(t.ra)                              AS runs_allowed,
    SUM(t.rf) - SUM(t.ra)                  AS run_diff,
    ROUND((SUM(t.rf) - SUM(t.ra)) / COUNT(*), 2) AS avg_run_diff_per_game
FROM (
    -- games where the team was home
    SELECT g.programid, g.hometeamscore AS rf, g.awayteamscore AS ra
    FROM jos2823_jsports_games g
    WHERE g.hometeamid = @teamid
      AND g.gamestatus = 'C'
      AND g.leaguegame = 1

    UNION ALL

    -- games where the team was away
    SELECT g.programid, g.awayteamscore AS rf, g.hometeamscore AS ra
    FROM jos2823_jsports_games g
    WHERE g.awayteamid = @teamid
      AND g.gamestatus = 'C'
      AND g.leaguegame = 1
) t
INNER JOIN jos2823_jsports_programs p ON p.id = t.programid
GROUP BY p.id, p.name, p.programstart
ORDER BY p.programstart DESC;


#Progrma and Division statistics for ALL teams assigned to division
SET @programid  = 39;
SET @divisionid = 409;   -- e.g. 12 for one division, or NULL for all

SELECT
    c.name          AS current_division,
    a.id            AS team_id,
    a.name          AS team_name,
    h.programid     AS hist_programid,
    h.programname   AS hist_program,
    h.divisionname  AS hist_division,
    (h.wins + h.losses + h.ties) AS gp,
    h.wins,
    h.losses,
    h.ties,
    ROUND(h.wins / NULLIF(h.wins + h.losses + h.ties, 0), 3) AS win_pct,
    h.points,
    h.runsscored,
    h.runsallowed,
    (h.runsscored - h.runsallowed) AS run_diff,
    ROUND(h.runsscored  / NULLIF(h.wins + h.losses + h.ties, 0), 2) AS avg_runs_scored_per_game,
    ROUND(h.runsallowed / NULLIF(h.wins + h.losses + h.ties, 0), 2) AS avg_runs_allowed_per_game,
    ROUND((h.runsscored - h.runsallowed) / NULLIF(h.wins + h.losses + h.ties, 0), 2) AS avg_run_diff_per_game
FROM jos2823_jsports_teams     AS a
INNER JOIN jos2823_jsports_map       AS b ON b.teamid = a.id
INNER JOIN jos2823_jsports_divisions AS c ON c.id     = b.divisionid
LEFT JOIN  jos2823_jsports_recordhistory AS h ON h.teamid = a.id
WHERE a.published IN (0, 1)
  AND b.published = 1
  AND b.programid = @programid
  AND (@divisionid IS NULL OR b.divisionid = @divisionid)
ORDER BY c.ordering, c.name, a.name, h.programid DESC;




#Head to Head stats for a team against others in their division
SET @teamid = 123;
SET @current_programid = 35;

SELECT
    o.name                                          AS opponent,
    COALESCE(p.name, 'Never played')                AS program,
    COALESCE(r.gp, 0)                               AS gp,
    COALESCE(r.wins, 0)                             AS wins,
    COALESCE(r.losses, 0)                           AS losses,
    COALESCE(r.ties, 0)                             AS ties,
    CONCAT(COALESCE(r.wins, 0), '-', COALESCE(r.losses, 0), '-', COALESCE(r.ties, 0)) AS record,
    COALESCE(r.runs_scored, 0)                      AS runs_scored,
    COALESCE(r.runs_allowed, 0)                     AS runs_allowed,
    COALESCE(r.runs_scored - r.runs_allowed, 0)     AS run_diff,
    ROUND((r.runs_scored - r.runs_allowed) / r.gp, 2) AS avg_run_diff_per_game
FROM (
    -- all teams currently in the team's division
    SELECT DISTINCT m2.teamid
    FROM jos2823_jsports_map m1
    INNER JOIN jos2823_jsports_map m2
            ON m2.programid  = m1.programid
           AND m2.divisionid = m1.divisionid
           AND m2.published  = 1
           AND m2.teamid    <> m1.teamid
    WHERE m1.teamid    = @teamid
      AND m1.programid = @current_programid
      AND m1.published = 1
) cur
INNER JOIN jos2823_jsports_teams o ON o.id = cur.teamid
LEFT JOIN (
    -- results vs each opponent, per program
    SELECT
        t.oppid,
        t.programid,
        COUNT(*)         AS gp,
        SUM(t.rf > t.ra) AS wins,
        SUM(t.rf < t.ra) AS losses,
        SUM(t.rf = t.ra) AS ties,
        SUM(t.rf)        AS runs_scored,
        SUM(t.ra)        AS runs_allowed
    FROM (
        SELECT g.programid, g.awayteamid AS oppid,
               g.hometeamscore AS rf, g.awayteamscore AS ra
        FROM jos2823_jsports_games g
        WHERE g.hometeamid = @teamid
          AND g.gamestatus = 'C'
          AND g.leaguegame = 1

        UNION ALL

        SELECT g.programid, g.hometeamid AS oppid,
               g.awayteamscore AS rf, g.hometeamscore AS ra
        FROM jos2823_jsports_games g
        WHERE g.awayteamid = @teamid
          AND g.gamestatus = 'C'
          AND g.leaguegame = 1
    ) t
    GROUP BY t.oppid, t.programid
) r ON r.oppid = cur.teamid
LEFT JOIN jos2823_jsports_programs p ON p.id = r.programid
ORDER BY o.name, p.programstart IS NULL, p.programstart DESC;

