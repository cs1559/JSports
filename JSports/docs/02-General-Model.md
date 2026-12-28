# General Model 
The general hierarch of the data model within JSports is:

Program -> Division -> Team

Within the team concept, the model includes rosters, schedules, game scores, record history, etc.


### Programs
A program represents a grouping of divisions and teams that will compete against each other within a given timeframe.  They could be defined based on a calendar year, a season (e.g. 2024 Spring Baseball, etc.) or thy can be defined based on a given day of the week (e.g. 2024 Monday Golf League).  

A program is probably one of the most important data element in the hierarchy.  It is used in calculating standings, record history, statistics and much more. 

### Divisions
A division represents a collection of individuals/teams that will be competing against each other.  There is a 1-to-many relationship between a program and the divisions within a program.  The component also supports the grouping of divisions.  An example is grouping divisions based on an AGE GROUP (e.g. 7U, 8U, etc.)

### Team(s)
The team represents an individual entity that will be competing.  The TEAM could also be an actual individual (in theory).


# Example

Organization:  Southwest Illinois Baseball (stored at the component options level).

Program: 2025 Spring Baseball

- Division:   7U
-- Illinois Gators
-- Highland Bulldogs
- Division:   8U
-- Edwardsville Tigers


