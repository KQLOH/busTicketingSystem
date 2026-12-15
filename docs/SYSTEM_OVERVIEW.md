# System Overview

> Outline to be filled in later.

## Overview
_What the AI Service Desk is, who uses it, and the problem it solves._

## Architecture diagram
_Placeholder: add a diagram (frontend ↔ Laravel API ↔ database, plus the optional LLM service)._

## Modules
_Frontend (`frontend/`), API controllers / Form Requests, `TicketService`, `TicketAnalyzer`, Eloquent models, migrations and seeders._

## Request flow
_Walk through e.g. "create ticket": request → validation → service → AI analysis → DB → JSON response._

## AI design and failure handling
_LLM call with a 20 s timeout, output validation, keyword-rules fallback, `ai_source = llm|rules`, creation never fails because of AI. See [API.md](API.md)._

## Key trade-offs
_e.g. synchronous AI call vs. queue, rules fallback vs. strict LLM, no authentication in the demo._

## Team roles
_Who owns backend, frontend, AI, docs and testing._
